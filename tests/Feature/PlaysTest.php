<?php

use App\Models\Quiz;
use App\Models\QuizUserStat;
use App\Models\User;

it('shows my plays most recent first, with unpublished quizzes unavailable', function () {
    $user = User::factory()->create();
    $old = Quiz::factory()->withQuestions(5)->create(['title' => 'Old']);
    $gone = Quiz::factory()->unpublished()->withQuestions(5)->create(['title' => 'Gone']);
    QuizUserStat::create(['user_id' => $user->id, 'quiz_id' => $old->id, 'attempts' => 3, 'best_reached' => 5, 'passed' => true, 'first_passed_at' => now(), 'last_played_at' => now()->subDay()]);
    QuizUserStat::create(['user_id' => $user->id, 'quiz_id' => $gone->id, 'attempts' => 1, 'best_reached' => 2, 'passed' => false, 'last_played_at' => now()]);

    $this->actingAs($user)->get(route('plays'))->assertInertia(fn ($page) => $page->component('Plays')
        ->where('plays.0.title', 'Gone')
        ->where('plays.0.available', false)
        ->where('plays.1.title', 'Old')
        ->where('plays.1.passed', true)
        ->where('plays.1.attempts', 3)
        ->where('plays.1.question_count', 5));
});
