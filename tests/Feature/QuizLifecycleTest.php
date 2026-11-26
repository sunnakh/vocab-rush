<?php

use App\Enums\QuizStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\User;

function questionPayload(int $count = 5): array
{
    return array_map(fn (int $i) => [
        'prompt' => "Word $i",
        'options' => ["Meaning $i", "Other $i", "Wrong $i", "Nope $i"],
        'correct_option_index' => 0,
    ], range(1, $count));
}

function quizPayload(array $overrides = []): array
{
    return [
        'title' => 'My quiz',
        'description' => null,
        'mode' => 'strict',
        'seconds_per_question' => 5,
        'questions' => questionPayload(),
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->creator = User::factory()->create();
    $this->actingAs($this->creator);
});

it('saves an incomplete draft and checks only length limits', function () {
    $this->post(route('studio.quizzes.store'), quizPayload(['questions' => [
        ['prompt' => '', 'options' => ['', '', '', ''], 'correct_option_index' => null],
    ]]))->assertRedirect();

    $quiz = Quiz::sole();
    expect($quiz->status)->toBe(QuizStatus::Draft)
        ->and($quiz->questions)->toHaveCount(1);

    $this->post(route('studio.quizzes.store'), quizPayload(['title' => str_repeat('x', 81)]))->assertSessionHasErrors('title');
    $this->post(route('studio.quizzes.store'), quizPayload(['mode' => 'casual']))->assertSessionHasErrors('mode');
});

it('updates a draft\'s questions in order, adding and deleting', function () {
    $quiz = Quiz::factory()->draft()->for($this->creator, 'creator')->withQuestions(3)->create();
    [$first, $second] = $quiz->questions;

    $this->put(route('studio.quizzes.update', $quiz), quizPayload(['questions' => [
        ['id' => $second->id, 'prompt' => 'Second, now first', 'options' => ['a', 'b', 'c', 'd'], 'correct_option_index' => 1],
        ['prompt' => 'Brand new', 'options' => ['e', 'f', 'g', 'h'], 'correct_option_index' => 2],
    ]]))->assertRedirect();

    expect($quiz->refresh()->questions->pluck('prompt')->all())->toBe(['Second, now first', 'Brand new'])
        ->and(Question::find($first->id))->toBeNull();
});

it('lets a draft question be deleted after a test play', function () {
    $quiz = Quiz::factory()->draft()->for($this->creator, 'creator')->withQuestions(5)->create();
    $this->withCredentials()->postJson(route('runs.store', $quiz))->assertCreated();
    $run = QuizRun::sole();
    $this->postJson(route('runs.answer', $run), ['index' => 0, 'reason' => 'timeout']);

    $this->put(route('studio.quizzes.update', $quiz), quizPayload(['questions' => []]))->assertRedirect();

    expect($quiz->questions()->count())->toBe(0);
});

it('requires a complete quiz to publish', function (array $questions, int $seconds, string $errorKey) {
    $quiz = Quiz::factory()->draft()->for($this->creator, 'creator')->create(['seconds_per_question' => $seconds]);
    foreach ($questions as $i => $q) {
        $quiz->questions()->create(['position' => $i, ...$q]);
    }

    $this->post(route('studio.quizzes.publish', $quiz), ['is_listed' => true])->assertSessionHasErrors($errorKey);

    expect($quiz->refresh()->status)->toBe(QuizStatus::Draft);
})->with([
    'too few questions' => [questionPayload(4), 5, 'questions'],
    'too many questions' => [questionPayload(16), 5, 'questions'],
    'timer too long' => [questionPayload(5), 11, 'seconds_per_question'],
    'empty prompt' => [[...questionPayload(4), ['prompt' => ' ', 'options' => ['a', 'b', 'c', 'd'], 'correct_option_index' => 0]], 5, 'questions.4'],
    'empty option' => [[...questionPayload(4), ['prompt' => 'x', 'options' => ['a', 'b', ' ', 'd'], 'correct_option_index' => 0]], 5, 'questions.4'],
    'duplicate options' => [[...questionPayload(4), ['prompt' => 'x', 'options' => ['Cat', 'dog', ' cat ', 'd'], 'correct_option_index' => 0]], 5, 'questions.4'],
    'no correct option' => [[...questionPayload(4), ['prompt' => 'x', 'options' => ['a', 'b', 'c', 'd'], 'correct_option_index' => null]], 5, 'questions.4'],
]);

it('publishes as listed or unlisted, choosing again on republish', function () {
    $quiz = Quiz::factory()->draft()->for($this->creator, 'creator')->withQuestions(5)->create();

    $this->post(route('studio.quizzes.publish', $quiz), ['is_listed' => false])->assertSessionHasNoErrors();
    $publishedAt = $quiz->refresh()->published_at;
    expect($quiz)->status->toBe(QuizStatus::Published)->is_listed->toBeFalse()
        ->and($publishedAt)->not->toBeNull();

    $this->post(route('studio.quizzes.unpublish', $quiz));
    $this->travel(1)->day();
    $this->post(route('studio.quizzes.publish', $quiz), ['is_listed' => true]);

    expect($quiz->refresh())->is_listed->toBeTrue()
        ->published_at->toEqual($publishedAt);
});

it('keeps published and unpublished quizzes immutable and undeletable', function (QuizStatus $status) {
    $quiz = Quiz::factory()->state(['status' => $status])->for($this->creator, 'creator')->withQuestions(5)->create();

    $this->get(route('studio.quizzes.edit', $quiz))->assertForbidden();
    $this->put(route('studio.quizzes.update', $quiz), quizPayload(['title' => 'Changed']))->assertForbidden();
    $this->delete(route('studio.quizzes.destroy', $quiz))->assertForbidden();

    expect($quiz->refresh()->title)->not->toBe('Changed')
        ->and($quiz->questions()->count())->toBe(5);
})->with([QuizStatus::Published, QuizStatus::Unpublished]);

it('deletes only drafts, with their test runs', function () {
    $quiz = Quiz::factory()->draft()->for($this->creator, 'creator')->withQuestions(5)->create();
    $this->withCredentials()->postJson(route('runs.store', $quiz))->assertCreated();

    $this->delete(route('studio.quizzes.destroy', $quiz))->assertRedirect(route('studio.index'));

    expect(Quiz::count())->toBe(0)->and(QuizRun::count())->toBe(0);
});

it('duplicates as a fresh draft with no runs or votes', function () {
    $quiz = Quiz::factory()->for($this->creator, 'creator')->withQuestions(5)->create(['runs_count' => 7, 'upvotes_count' => 3]);

    $this->post(route('studio.quizzes.duplicate', $quiz))->assertRedirect();

    $copy = Quiz::where('id', '!=', $quiz->id)->sole();
    expect($copy)
        ->status->toBe(QuizStatus::Draft)
        ->title->toBe($quiz->title.' (copy)')
        ->runs_count->toBe(0)
        ->upvotes_count->toBe(0)
        ->published_at->toBeNull()
        ->and($copy->questions->pluck('prompt'))->toEqual($quiz->questions->pluck('prompt'));
});

it('keeps studio actions to the creator', function () {
    $quiz = Quiz::factory()->draft()->withQuestions(5)->create();

    $this->get(route('studio.quizzes.edit', $quiz))->assertForbidden();
    $this->post(route('studio.quizzes.publish', $quiz), ['is_listed' => true])->assertForbidden();
    $this->delete(route('studio.quizzes.destroy', $quiz))->assertForbidden();
    $this->get(route('studio.quizzes.stats', $quiz))->assertForbidden();
});

it('allows a draft test play only once the draft is complete', function () {
    $quiz = Quiz::factory()->draft()->for($this->creator, 'creator')->withQuestions(2)->create();

    $this->withCredentials()->postJson(route('runs.store', $quiz))->assertUnprocessable();
});
