<?php

use App\Models\Quiz;
use App\Models\QuizUserStat;
use App\Models\User;

it('lists only published, listed quizzes, sorted and filtered', function () {
    $popular = Quiz::factory()->create(['title' => 'Popular one', 'upvotes_count' => 9, 'runs_count' => 1]);
    $played = Quiz::factory()->casual()->create(['title' => 'Played one', 'upvotes_count' => 1, 'runs_count' => 50]);
    Quiz::factory()->create(['is_listed' => false]);
    Quiz::factory()->draft()->create();
    Quiz::factory()->unpublished()->create();

    $this->get(route('home'))->assertInertia(fn ($page) => $page->component('Explore')
        ->has('quizzes.data', 2)
        ->where('quizzes.data.0.ulid', $popular->ulid));

    $this->get(route('home', ['sort' => 'played']))->assertInertia(fn ($page) => $page->where('quizzes.data.0.ulid', $played->ulid));
    $this->get(route('home', ['mode' => 'casual']))->assertInertia(fn ($page) => $page->has('quizzes.data', 1));
});

it('searches title and description ignoring case', function () {
    Quiz::factory()->create(['title' => 'French Verbs', 'description' => 'Irregular ones']);
    Quiz::factory()->create(['title' => 'Animals', 'description' => 'Mostly FRENCH names']);
    Quiz::factory()->create(['title' => 'Colours', 'description' => null]);

    $this->get(route('home', ['search' => 'french']))->assertInertia(fn ($page) => $page->has('quizzes.data', 2));
    $this->get(route('home', ['search' => '100%']))->assertInertia(fn ($page) => $page->has('quizzes.data', 0));
});

it('features the longest-published listed Strict quiz for the landing button', function () {
    Quiz::factory()->casual()->create(['published_at' => now()->subYear()]);
    Quiz::factory()->create(['is_listed' => false, 'published_at' => now()->subYear()]);
    Quiz::factory()->draft()->create();
    $demo = Quiz::factory()->create(['published_at' => now()->subMonth()]);
    Quiz::factory()->create(['published_at' => now()->subDay()]);

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('featured.ulid', $demo->ulid));
    $this->get(route('home', ['search' => 'x']))->assertInertia(fn ($page) => $page->where('featured', null));
});

it('leaves out the landing button when no listed Strict quiz is published', function () {
    Quiz::factory()->casual()->create();

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('featured', null));
});

it('marks only the seeded demo account as the official creator', function () {
    $official = User::factory()->create(['google_id' => User::OFFICIAL_GOOGLE_ID, 'name' => 'Vocab Rush']);
    Quiz::factory()->for($official, 'creator')->create(['upvotes_count' => 2]);
    Quiz::factory()->create(['upvotes_count' => 1]);

    $this->get(route('home'))->assertInertia(fn ($page) => $page
        ->where('quizzes.data.0.creator.official', true)
        ->where('quizzes.data.1.creator.official', false)
        ->missing('quizzes.data.0.creator.google_id'));
});

it('gives guests and searches no player panel', function () {
    Quiz::factory()->create();

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('player', null));
    $this->actingAs(User::factory()->create())
        ->get(route('home', ['search' => 'x']))->assertInertia(fn ($page) => $page->where('player', null));
});

it('points a signed-in player at their latest unpassed quiz, with their own record only', function () {
    $user = User::factory()->create();
    $passed = Quiz::factory()->withQuestions(5)->create();
    $older = Quiz::factory()->withQuestions(5)->create();
    $latest = Quiz::factory()->withQuestions(6)->create();
    $gone = Quiz::factory()->unpublished()->withQuestions(5)->create();
    $stat = fn (Quiz $quiz, array $extra) => QuizUserStat::create(['user_id' => $user->id, 'quiz_id' => $quiz->id, ...$extra]);
    $stat($passed, ['attempts' => 2, 'best_reached' => 5, 'passed' => true, 'first_passed_at' => now(), 'last_played_at' => now()]);
    $stat($gone, ['attempts' => 1, 'best_reached' => 1, 'passed' => false, 'last_played_at' => now()->subMinute()]);
    $stat($latest, ['attempts' => 4, 'best_reached' => 3, 'passed' => false, 'last_played_at' => now()->subMinutes(2)]);
    $stat($older, ['attempts' => 1, 'best_reached' => 2, 'passed' => false, 'last_played_at' => now()->subHour()]);
    // Another player's stats never show up.
    QuizUserStat::create(['user_id' => User::factory()->create()->id, 'quiz_id' => $older->id, 'attempts' => 9, 'best_reached' => 5, 'passed' => true, 'last_played_at' => now()->addMinute()]);

    $this->actingAs($user)->get(route('home'))->assertInertia(fn ($page) => $page
        ->where('player.next', ['ulid' => $latest->ulid, 'title' => $latest->title, 'question_count' => 6, 'best_reached' => 3, 'attempts' => 4])
        ->where('player.record', ['played' => 4, 'passed' => 1, 'runs' => 8])
        ->where('player.creator', null));
});

it('suggests the most-played quiz a new player has not played or made', function () {
    $user = User::factory()->create();
    Quiz::factory()->for($user, 'creator')->create(['runs_count' => 99]);
    Quiz::factory()->create(['is_listed' => false, 'runs_count' => 50]);
    $popular = Quiz::factory()->withQuestions(7)->create(['runs_count' => 20]);
    Quiz::factory()->create(['runs_count' => 3]);

    $this->actingAs($user)->get(route('home'))->assertInertia(fn ($page) => $page
        ->where('player.next', ['ulid' => $popular->ulid, 'title' => $popular->title, 'question_count' => 7, 'best_reached' => 0, 'attempts' => 0])
        ->where('player.record', ['played' => 0, 'passed' => 0, 'runs' => 0]));
});

it('totals plays on the published quizzes a creator made', function () {
    $user = User::factory()->create();
    Quiz::factory()->for($user, 'creator')->create(['runs_count' => 12]);
    Quiz::factory()->for($user, 'creator')->create(['runs_count' => 5, 'is_listed' => false]);
    Quiz::factory()->for($user, 'creator')->draft()->create();
    Quiz::factory()->create(['runs_count' => 40]);

    $this->actingAs($user)->get(route('home'))->assertInertia(fn ($page) => $page
        ->where('player.creator', ['published' => 2, 'plays' => 17]));
});
