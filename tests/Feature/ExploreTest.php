<?php

use App\Models\Quiz;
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
