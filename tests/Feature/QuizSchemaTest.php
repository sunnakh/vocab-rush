<?php

use App\Enums\QuizMode;
use App\Enums\QuizStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\User;
use App\Services\QuizPublisher;
use Database\Seeders\DatabaseSeeder;

it('seeds ten publishable demo quizzes from three creators, even when run twice', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $quizzes = Quiz::query()->with('questions')->orderBy('id')->get();

    expect($quizzes)->toHaveCount(10)
        ->and($quizzes->pluck('user_id')->unique())->toHaveCount(3)
        ->and($quizzes->pluck('mode')->unique()->all())->toEqualCanonicalizing([QuizMode::Strict, QuizMode::Casual])
        ->and($quizzes->pluck('status')->unique()->all())->toBe([QuizStatus::Published])
        ->and($quizzes->first()->title)->toBe('Tricky English Words');

    // Every demo quiz meets the same rules as a creator's publish.
    $quizzes->each(fn (Quiz $quiz) => app(QuizPublisher::class)->assertPublishable($quiz));
});

it('keeps the demo accounts, their quizzes and stats when the seeder runs again', function () {
    $this->seed(DatabaseSeeder::class);
    $quiz = Quiz::query()->where('title', 'Tricky English Words')->sole();
    $quiz->update(['runs_count' => 7, 'passes_count' => 2]);
    $quiz->creator->update(['name' => 'Demo Creator']);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(3)
        ->and($quiz->creator->refresh())->name->toBe('Vocab Rush')
        ->and(Quiz::query()->count())->toBe(10)
        ->and($quiz->refresh())->runs_count->toBe(7)->passes_count->toBe(2);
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
