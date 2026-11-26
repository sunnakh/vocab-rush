<?php

use App\Enums\QuizMode;
use App\Enums\QuizStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use Database\Seeders\DatabaseSeeder;

it('seeds one published Strict demo quiz, even when run twice', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $quiz = Quiz::sole();

    expect($quiz)
        ->mode->toBe(QuizMode::Strict)
        ->status->toBe(QuizStatus::Published)
        ->and($quiz->questions)->toHaveCount(8)
        ->each(fn ($question) => $question->options->toHaveCount(4));
});

it('keeps questions in position order', function () {
    $quiz = Quiz::factory()->create();
    Question::factory()->for($quiz)->create(['position' => 1, 'prompt' => 'second']);
    Question::factory()->for($quiz)->create(['position' => 0, 'prompt' => 'first']);

    expect($quiz->questions->pluck('prompt')->all())->toBe(['first', 'second']);
});

it('stores run timestamps to the millisecond', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();

    $run = QuizRun::query()->create([
        'quiz_id' => $quiz->id,
        'guest_token' => 'guest',
        'mode' => QuizMode::Strict,
        'question_order' => $quiz->questions->modelKeys(),
        'started_at' => '2026-01-01 10:00:00.250',
        'current_issued_at' => '2026-01-01 10:00:00.250',
    ]);

    $run->refresh();

    expect($run->started_at->format('v'))->toBe('250')
        ->and($run->current_issued_at->format('v'))->toBe('250');
});

it('routes quizzes by their public ulid', function () {
    $quiz = Quiz::factory()->create();

    expect($quiz->getRouteKeyName())->toBe('ulid')
        ->and($quiz->ulid)->toHaveLength(26);
});
