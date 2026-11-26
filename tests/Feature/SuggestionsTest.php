<?php

use App\Models\Quiz;
use App\Models\QuizUserStat;
use App\Models\User;
use App\Services\Suggestions;

function suggestionTitles(Quiz $quiz): array
{
    return test()->get(route('quizzes.show', $quiz))->assertOk()->viewData('page')['props']['suggestions'];
}

it('scores by same creator, similar pass rate and votes', function () {
    $current = Quiz::factory()->create(['runs_count' => 10, 'passes_count' => 5]);
    $config = config('quiz.suggestions');
    $service = app(Suggestions::class);

    $sameCreator = Quiz::factory()->for($current->creator, 'creator')->create();
    $similar = Quiz::factory()->create(['runs_count' => 20, 'passes_count' => 10, 'upvotes_count' => 9]);
    $fewRuns = Quiz::factory()->create(['runs_count' => 9, 'passes_count' => 9]);

    expect($service->score($current, $sameCreator, $config))->toBe(3 + 2 * 0.5 + 0.0)
        ->and($service->score($current, $similar, $config))->toBe(0 + 2 * 1.0 + 1.0)
        ->and($service->score($current, $fewRuns, $config))->toBe(0 + 2 * 0.5 + 0.0);
});

it('suggests up to 12 published, listed quizzes with at most 3 per creator', function () {
    $current = Quiz::factory()->create();
    $prolific = User::factory()->create();
    Quiz::factory()->count(5)->for($prolific, 'creator')->create(['upvotes_count' => 1000]);
    Quiz::factory()->count(12)->create();
    Quiz::factory()->create(['is_listed' => false, 'upvotes_count' => 5000]);
    Quiz::factory()->unpublished()->create(['upvotes_count' => 5000]);
    Quiz::factory()->draft()->create(['upvotes_count' => 5000]);

    $suggestions = collect(suggestionTitles($current));

    expect($suggestions)->toHaveCount(12)
        ->and($suggestions->pluck('ulid'))->not->toContain($current->ulid)
        ->and($suggestions->where('creator.name', $prolific->name))->toHaveCount(3)
        ->and($suggestions->take(3)->pluck('creator.name')->unique()->all())->toBe([$prolific->name]);
});

it('leaves out quizzes the viewer passed or created', function () {
    $viewer = User::factory()->create();
    $current = Quiz::factory()->create();
    $passed = Quiz::factory()->create();
    $own = Quiz::factory()->for($viewer, 'creator')->create();
    $other = Quiz::factory()->create();
    QuizUserStat::create(['user_id' => $viewer->id, 'quiz_id' => $passed->id, 'attempts' => 1, 'best_reached' => 5, 'passed' => true, 'last_played_at' => now()]);

    $this->actingAs($viewer);

    expect(collect(suggestionTitles($current))->pluck('ulid')->all())->toBe([$other->ulid]);
});
