<?php

use App\Models\Quiz;
use App\Models\QuizVote;
use App\Models\User;

it('toggles an upvote and keeps the count in step', function () {
    $quiz = Quiz::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->post(route('quizzes.vote', $quiz))->assertRedirect();
    expect($quiz->refresh()->upvotes_count)->toBe(1)->and(QuizVote::count())->toBe(1);

    $this->post(route('quizzes.vote', $quiz));
    expect($quiz->refresh()->upvotes_count)->toBe(0)->and(QuizVote::count())->toBe(0);
});

it('does not allow voting on your own quiz', function () {
    $quiz = Quiz::factory()->create();
    $this->actingAs($quiz->creator);

    $this->post(route('quizzes.vote', $quiz))->assertForbidden();
    expect($quiz->refresh()->upvotes_count)->toBe(0);
});

it('allows voting only on published, listed quizzes', function (array $state) {
    $quiz = Quiz::factory()->create($state);
    $this->actingAs(User::factory()->create());

    $this->post(route('quizzes.vote', $quiz))->assertNotFound();
})->with([
    'unlisted' => [['is_listed' => false]],
    'unpublished' => [['status' => 'unpublished']],
    'draft' => [['status' => 'draft']],
]);

it('sends guests to sign in instead of voting', function () {
    $quiz = Quiz::factory()->create();

    $this->post(route('quizzes.vote', $quiz))->assertRedirect(route('auth.google.redirect'));
    expect($quiz->refresh()->upvotes_count)->toBe(0);
});

it('rate-limits voting per user', function () {
    config(['quiz.rate_limits.vote_per_minute' => 2]);
    $quiz = Quiz::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->post(route('quizzes.vote', $quiz))->assertRedirect();
    $this->post(route('quizzes.vote', $quiz))->assertRedirect();
    $this->post(route('quizzes.vote', $quiz))->assertTooManyRequests();
});

it('rate-limits starting runs per guest', function () {
    config(['quiz.rate_limits.start_run_per_minute' => 2]);
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $this->withCredentials()->withCookie('guest_token', 'guest-a');

    $this->postJson(route('runs.store', $quiz))->assertCreated();
    $this->postJson(route('runs.store', $quiz))->assertCreated();
    $this->postJson(route('runs.store', $quiz))->assertTooManyRequests();
});
