<?php

use App\Enums\QuizStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use App\Models\RunAnswer;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Carbon::setTestNow('2026-11-25 12:00:00.000');
    $this->withCredentials()->withCookie('guest_token', 'guest-a');
});

function startRun(Quiz $quiz): TestResponse
{
    return test()->postJson(route('runs.store', $quiz));
}

/** The displayed index of the correct option for the run's current question. */
function correctDisplayed(QuizRun $run): int
{
    $run->refresh();
    $questionId = $run->question_order[$run->current_index];
    $correct = Question::find($questionId)->correct_option_index;

    return array_search($correct, $run->option_orders[$questionId], true);
}

function answer(QuizRun $run, array $body): TestResponse
{
    return test()->postJson(route('runs.answer', $run), ['index' => $run->refresh()->current_index, ...$body]);
}

function answerCorrectly(QuizRun $run): TestResponse
{
    return answer($run, ['displayed_index' => correctDisplayed($run)]);
}

it('sends only the current question, with no answer data', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();

    $response = startRun($quiz)->assertCreated()
        ->assertJsonStructure(['run' => ['id', 'mode', 'total', 'seconds_per_question'], 'question' => ['index', 'prompt', 'options']]);

    expect($response->json('question'))->toHaveKeys(['index', 'prompt', 'options'])->toHaveCount(3)
        ->and($response->json('question.options'))->toHaveCount(4)
        ->and($response->getContent())->not->toContain('correct')->not->toContain('option_orders');
});

it('passes a run when every question is answered correctly and counts it once', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $run = QuizRun::find(startRun($quiz)->json('run.id'));

    foreach (range(1, 4) as $_) {
        answerCorrectly($run)->assertOk()->assertJsonPath('result', 'correct')->assertJsonStructure(['question' => ['index', 'prompt', 'options']]);
    }

    answerCorrectly($run)->assertOk()->assertExactJson(['result' => 'passed', 'reason' => null, 'reached' => 5, 'total' => 5]);

    expect($run->refresh()->status->value)->toBe('passed')
        ->and(RunAnswer::where('quiz_run_id', $run->id)->where('is_correct', true)->count())->toBe(5)
        ->and($quiz->refresh()->only('runs_count', 'passes_count', 'reached_sum'))
        ->toBe(['runs_count' => 1, 'passes_count' => 1, 'reached_sum' => 5]);
});

it('ends the run on a wrong answer without revealing the correct one', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $run = QuizRun::find(startRun($quiz)->json('run.id'));
    answerCorrectly($run);

    $wrong = (correctDisplayed($run) + 1) % 4;

    answer($run, ['displayed_index' => $wrong])->assertOk()
        ->assertExactJson(['result' => 'failed', 'reason' => 'wrong_answer', 'reached' => 1, 'total' => 5]);

    $last = RunAnswer::where('quiz_run_id', $run->id)->latest('id')->first();

    expect($last->is_correct)->toBeFalse()
        ->and($last->chosen_option_index)->toBe($run->refresh()->option_orders[$last->question_id][$wrong])
        ->and($quiz->refresh()->only('runs_count', 'passes_count', 'reached_sum'))
        ->toBe(['runs_count' => 1, 'passes_count' => 0, 'reached_sum' => 1]);
});

it('accepts an answer at exactly the timer plus grace and times out 1 ms later', function (int $elapsedMs, string $result, ?string $reason) {
    $quiz = Quiz::factory()->withQuestions(5)->create(['seconds_per_question' => 2]);
    $run = QuizRun::find(startRun($quiz)->json('run.id'));

    Carbon::setTestNow(Carbon::now()->addMilliseconds($elapsedMs));

    answerCorrectly($run)->assertOk()->assertJsonPath('result', $result)->assertJsonPath('reason', $reason);

    expect(RunAnswer::where('quiz_run_id', $run->id)->value('time_ms'))->toBe($elapsedMs);
})->with([
    'well within the timer' => [1200, 'correct', null],
    'inside the grace period' => [3000, 'correct', null],
    'exactly at the limit' => [3500, 'correct', null],
    '1 ms past the limit' => [3501, 'failed', 'timeout'],
]);

it('times each question from when it was issued, not from the run start', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create(['seconds_per_question' => 2]);
    $run = QuizRun::find(startRun($quiz)->json('run.id'));

    Carbon::setTestNow(Carbon::now()->addMilliseconds(3000));
    answerCorrectly($run)->assertJsonPath('result', 'correct');

    Carbon::setTestNow(Carbon::now()->addMilliseconds(3500));
    answerCorrectly($run)->assertJsonPath('result', 'correct');
});

it('fails the run with the reason the client reports', function (string $reason) {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $run = QuizRun::find(startRun($quiz)->json('run.id'));

    answer($run, ['reason' => $reason])->assertOk()->assertJsonPath('result', 'failed')->assertJsonPath('reason', $reason);

    expect(RunAnswer::where('quiz_run_id', $run->id)->first())
        ->chosen_option_index->toBeNull()
        ->failure_reason->value->toBe($reason);
})->with(['timeout', 'focus_lost']);

it('rejects duplicate and stale answers without advancing or recounting', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $run = QuizRun::find(startRun($quiz)->json('run.id'));
    $correct = correctDisplayed($run);

    $this->postJson(route('runs.answer', $run), ['index' => 0, 'displayed_index' => $correct])->assertOk();
    $this->postJson(route('runs.answer', $run), ['index' => 0, 'displayed_index' => $correct])->assertConflict();

    expect($run->refresh()->current_index)->toBe(1)
        ->and(RunAnswer::where('quiz_run_id', $run->id)->count())->toBe(1);

    answer($run, ['reason' => 'timeout'])->assertJsonPath('result', 'failed');
    $this->postJson(route('runs.answer', $run), ['index' => 1, 'reason' => 'timeout'])->assertConflict();

    expect($quiz->refresh()->runs_count)->toBe(1)
        ->and(RunAnswer::where('quiz_run_id', $run->id)->count())->toBe(2);
});

it('accepts answers only from the run owner', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $run = QuizRun::find(startRun($quiz)->json('run.id'));

    $this->withCookie('guest_token', 'guest-b');
    answer($run, ['displayed_index' => 0])->assertNotFound();

    $this->actingAs(User::factory()->create());
    answer($run, ['displayed_index' => 0])->assertNotFound();

    expect($run->refresh()->current_index)->toBe(0);
});

it('abandons the open run when the player starts a new one', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $first = QuizRun::find(startRun($quiz)->json('run.id'));
    answerCorrectly($first);

    startRun($quiz)->assertCreated();

    expect($first->refresh())->status->value->toBe('abandoned')->reached->toBe(1)
        ->and($quiz->refresh()->only('runs_count', 'reached_sum'))->toBe(['runs_count' => 1, 'reached_sum' => 1]);
});

it('closes an open run past its deadline as a timeout when the player starts again', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create(['seconds_per_question' => 2]);
    $first = QuizRun::find(startRun($quiz)->json('run.id'));

    Carbon::setTestNow(Carbon::now()->addMinutes(5));
    startRun($quiz)->assertCreated();

    expect($first->refresh())->status->value->toBe('failed')->failure_reason->value->toBe('timeout');
});

it('abandons a run on the next request after the quiz is unpublished', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $run = QuizRun::find(startRun($quiz)->json('run.id'));

    $quiz->update(['status' => QuizStatus::Unpublished]);

    answerCorrectly($run)->assertOk()->assertExactJson(['result' => 'abandoned']);

    expect($run->refresh()->status->value)->toBe('abandoned')
        ->and(RunAnswer::where('quiz_run_id', $run->id)->count())->toBe(0);
});

it('never counts the creator\'s own runs', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $this->actingAs($quiz->creator);

    $run = QuizRun::find(startRun($quiz)->json('run.id'));
    answer($run, ['reason' => 'timeout'])->assertJsonPath('result', 'failed');

    expect($quiz->refresh()->runs_count)->toBe(0)
        ->and(QuizUserStat::count())->toBe(0);
});

it('keeps per-user stats for signed-in players', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $this->actingAs($user = User::factory()->create());

    $run = QuizRun::find(startRun($quiz)->json('run.id'));
    answerCorrectly($run);
    answer($run, ['reason' => 'timeout'])->assertJsonPath('attempt', 1)->assertJsonPath('best', 1);

    $run = QuizRun::find(startRun($quiz)->json('run.id'));
    foreach (range(1, 4) as $_) {
        answerCorrectly($run);
    }
    answerCorrectly($run)->assertJsonPath('result', 'passed')->assertJsonPath('attempt', 2)->assertJsonPath('best', 5);

    expect(QuizUserStat::where('user_id', $user->id)->first())
        ->attempts->toBe(2)
        ->best_reached->toBe(5)
        ->passed->toBeTrue()
        ->first_passed_at->not->toBeNull();
});

it('lets only the creator open or play drafts and unpublished quizzes', function () {
    $draft = Quiz::factory()->draft()->withQuestions(5)->create();
    $unpublished = Quiz::factory()->unpublished()->withQuestions(5)->create();

    $this->get(route('quizzes.show', $draft))->assertNotFound();
    startRun($draft)->assertNotFound();
    startRun($unpublished)->assertNotFound();
    $this->get(route('quizzes.show', $unpublished))->assertOk()->assertInertia(fn ($page) => $page->component('quiz/Unavailable'));

    $this->actingAs($draft->creator);
    startRun($draft)->assertCreated();
});
