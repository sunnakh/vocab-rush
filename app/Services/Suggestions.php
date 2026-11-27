<?php

namespace App\Services;

use App\Enums\QuizStatus;
use App\Enums\RunStatus;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use App\Support\Player;
use Illuminate\Support\Collection;

/**
 * Up to 12 suggestions for a quiz page, scored on page load from cached columns:
 *
 *   w_author × (same creator) + w_stats × (1 − |pass_rate_a − pass_rate_b|) + w_votes × log10(1 + upvotes)
 *
 * One query loads the candidates; the score is computed in PHP so it works the same on SQLite and PostgreSQL.
 */
class Suggestions
{
    /** @return Collection<int, Quiz> */
    public function for(Quiz $quiz, Player $player): Collection
    {
        $config = config('quiz.suggestions');

        $candidates = Quiz::query()
            ->where('status', QuizStatus::Published)
            ->where('is_listed', true)
            ->whereKeyNot($quiz->id)
            ->when($player->user, fn ($q, $user) => $q->where('user_id', '!=', $user->id))
            ->whereNotIn('id', $this->passedQuizIds($player))
            ->with('creator:id,google_id,name,avatar_url')
            ->withCount('questions')
            ->get();

        return $candidates
            ->map(fn (Quiz $candidate) => [$candidate, $this->score($quiz, $candidate, $config)])
            ->sortByDesc(fn (array $pair) => $pair[1])
            ->groupBy(fn (array $pair) => $pair[0]->user_id)
            ->flatMap(fn (Collection $byCreator) => $byCreator->take($config['per_creator']))
            ->sortByDesc(fn (array $pair) => $pair[1])
            ->take($config['limit'])
            ->map(fn (array $pair) => $pair[0])
            ->values();
    }

    /** @param  array<string, float|int>  $config */
    public function score(Quiz $current, Quiz $candidate, array $config): float
    {
        $statsTerm = $current->hasEnoughRuns() && $candidate->hasEnoughRuns()
            ? 1 - abs((float) $current->passRate() - (float) $candidate->passRate())
            : 0.5;

        return $config['w_author'] * ($current->user_id === $candidate->user_id ? 1 : 0)
            + $config['w_stats'] * $statsTerm
            + $config['w_votes'] * log10(1 + $candidate->upvotes_count);
    }

    /** @return array<int, int> */
    private function passedQuizIds(Player $player): array
    {
        if ($player->user !== null) {
            return QuizUserStat::query()->where(['user_id' => $player->user->id, 'passed' => true])->pluck('quiz_id')->map(intval(...))->all();
        }

        return QuizRun::query()
            ->where(['guest_token' => $player->guestToken, 'status' => RunStatus::Passed])
            ->distinct()
            ->pluck('quiz_id')
            ->map(intval(...))
            ->all();
    }
}
