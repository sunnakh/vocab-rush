<?php

use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\RunAnswer;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withCredentials()->withCookie('guest_token', 'guest-a');
    $this->quiz = Quiz::factory()->casual()->withQuestions(5)->create(['seconds_per_question' => 5]);
    $this->quiz->questions->each->update(['correct_option_index' => 2]);
});

function startCasual(Quiz $quiz): array
{
    return test()->postJson(route('runs.store', $quiz))->assertCreated()->json();
}

/** @param  list<array<string, mixed>>  $log */
function submitLog(string $runId, array $log): TestResponse
{
    return test()->postJson(route('runs.submit', $runId), ['log' => $log]);
}

function correctLog(array $payload): array
{
    return array_map(fn ($q) => ['question_id' => $q['id'], 'chosen_option_index' => 2, 'time_ms' => 1200], $payload['questions']);
}

it('sends every question with a salted hash of the correct option', function () {
    $payload = startCasual($this->quiz);
    $run = QuizRun::find($payload['run']['id']);

    expect($payload['questions'])->toHaveCount(5)
        ->and($payload['salt'])->toBe($run->salt);

    foreach ($payload['questions'] as $q) {
        expect($q)->toHaveKeys(['id', 'prompt', 'options', 'answer_hash'])->not->toHaveKey('correct_option_index')
            ->and($q['answer_hash'])->toBe(hash('sha256', $run->salt.':'.$q['id'].':'.$q['options'][2]));
    }
});

it('passes a run only when the server agrees every answer is correct', function () {
    $payload = startCasual($this->quiz);

    submitLog($payload['run']['id'], correctLog($payload))->assertOk()
        ->assertJsonPath('result', 'passed')->assertJsonPath('reached', 5);

    expect($this->quiz->refresh()->only('runs_count', 'passes_count'))->toBe(['runs_count' => 1, 'passes_count' => 1]);
});

it('rejects a tampered log that carries on past a wrong answer', function () {
    $payload = startCasual($this->quiz);
    $log = correctLog($payload);
    $log[1]['chosen_option_index'] = 0;

    submitLog($payload['run']['id'], $log)->assertUnprocessable();

    expect(RunAnswer::count())->toBe(0);
});

it('fails the run at the first answer the server finds wrong', function () {
    $payload = startCasual($this->quiz);
    $log = array_slice(correctLog($payload), 0, 2);
    $log[1]['chosen_option_index'] = 0;

    submitLog($payload['run']['id'], $log)->assertOk()
        ->assertJsonPath('result', 'failed')->assertJsonPath('reason', 'wrong_answer')->assertJsonPath('reached', 1);
});

it('records a fail with the reason the client reports', function () {
    $payload = startCasual($this->quiz);
    $log = array_slice(correctLog($payload), 0, 2);
    $log[] = ['question_id' => $payload['questions'][2]['id'], 'chosen_option_index' => null, 'reason' => 'focus_lost', 'time_ms' => 800];

    submitLog($payload['run']['id'], $log)->assertJsonPath('result', 'failed')->assertJsonPath('reason', 'focus_lost')->assertJsonPath('reached', 2);

    expect(RunAnswer::count())->toBe(3);
});

it('counts a correct answer reported past the timer and grace as a timeout', function () {
    $payload = startCasual($this->quiz);
    $log = array_slice(correctLog($payload), 0, 1);
    $log[0]['time_ms'] = 6501;

    submitLog($payload['run']['id'], $log)->assertJsonPath('result', 'failed')->assertJsonPath('reason', 'timeout');
});

it('rejects malformed logs without recording anything', function (Closure $tamper) {
    $payload = startCasual($this->quiz);

    submitLog($payload['run']['id'], $tamper(correctLog($payload)))->assertUnprocessable();

    expect(RunAnswer::count())->toBe(0)
        ->and(QuizRun::find($payload['run']['id'])->status->value)->toBe('in_progress');
})->with([
    'unknown question' => [fn (array $log) => [...array_slice($log, 0, 4), ['question_id' => 999999, 'chosen_option_index' => 2, 'time_ms' => 1]]],
    'repeated question' => [fn (array $log) => [...array_slice($log, 0, 4), $log[0]]],
    'entries after a fail' => [fn (array $log) => [['question_id' => $log[0]['question_id'], 'chosen_option_index' => 0, 'time_ms' => 1], ...array_slice($log, 1)]],
    'incomplete pass' => [fn (array $log) => array_slice($log, 0, 3)],
]);

it('accepts a log only once', function () {
    $payload = startCasual($this->quiz);

    submitLog($payload['run']['id'], correctLog($payload))->assertOk();
    submitLog($payload['run']['id'], correctLog($payload))->assertConflict();

    expect($this->quiz->refresh()->runs_count)->toBe(1);
});

it('accepts a log only from the run owner', function () {
    $payload = startCasual($this->quiz);

    $this->withCookie('guest_token', 'guest-b');
    submitLog($payload['run']['id'], correctLog($payload))->assertNotFound();
});

it('abandons the run when the quiz was unpublished meanwhile', function () {
    $payload = startCasual($this->quiz);
    $this->quiz->update(['status' => QuizStatus::Unpublished]);

    submitLog($payload['run']['id'], correctLog($payload))->assertExactJson(['result' => 'abandoned']);
});
