<?php

namespace App\Services;

use App\Enums\FailureReason;
use App\Enums\QuizMode;
use App\Enums\RunStatus;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use App\Models\RunAnswer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Creator analytics. Counts finished runs only and never the creator's own.
 */
class QuizStats
{
    /** @return array<string, mixed> */
    public function for(Quiz $quiz): array
    {
        $runs = $this->countedRuns($quiz);
        $total = (clone $runs)->count();
        $passed = (clone $runs)->where('status', RunStatus::Passed)->count();

        return [
            'selfReported' => $quiz->mode === QuizMode::Casual,
            'totals' => [
                'runs' => $total,
                'unique_players' => (clone $runs)->distinct()->count('user_id') + (clone $runs)->distinct()->count('guest_token'),
                'pass_rate' => $total > 0 ? $passed / $total : null,
            ],
            'questions' => $this->perQuestion($quiz, $runs),
            'players' => $this->perPlayer($quiz, $runs),
        ];
    }

    /** @return Builder<QuizRun> */
    private function countedRuns(Quiz $quiz): Builder
    {
        return QuizRun::query()
            ->where('quiz_id', $quiz->id)
            ->where('status', '!=', RunStatus::InProgress)
            ->where(fn (Builder $q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $quiz->user_id));
    }

    /**
     * @param  Builder<QuizRun>  $runs
     * @return array<int, array<string, mixed>>
     */
    private function perQuestion(Quiz $quiz, Builder $runs): array
    {
        $answers = fn () => RunAnswer::query()->whereIn('quiz_run_id', (clone $runs)->select('id'));

        $rows = $answers()
            ->select('question_id')
            ->selectRaw('count(*) as answered')
            ->selectRaw('sum(case when is_correct then 1 else 0 end) as correct')
            ->selectRaw('avg(time_ms) as avg_time_ms')
            ->selectRaw('sum(case when failure_reason = ? then 1 else 0 end) as wrong', [FailureReason::WrongAnswer->value])
            ->selectRaw('sum(case when failure_reason = ? then 1 else 0 end) as timeouts', [FailureReason::Timeout->value])
            ->selectRaw('sum(case when failure_reason = ? then 1 else 0 end) as focus_lost', [FailureReason::FocusLost->value])
            ->groupBy('question_id')
            ->toBase()
            ->get()
            ->keyBy('question_id');

        // Most-picked wrong option per question: rows come sorted, so the first per question wins.
        $mostPickedWrong = $answers()
            ->where('is_correct', false)
            ->whereNotNull('chosen_option_index')
            ->select('question_id', 'chosen_option_index', DB::raw('count(*) as picks'))
            ->groupBy('question_id', 'chosen_option_index')
            ->orderByDesc('picks')
            ->toBase()
            ->get()
            ->unique('question_id')
            ->keyBy('question_id');

        return $quiz->questions->map(function ($question) use ($rows, $mostPickedWrong) {
            $row = $rows->get($question->id);
            $wrong = $mostPickedWrong->get($question->id);
            $answered = (int) ($row->answered ?? 0);

            return [
                'prompt' => $question->prompt,
                'answered' => $answered,
                'correct_rate' => $answered > 0 ? (int) $row->correct / $answered : null,
                'most_picked_wrong' => $wrong ? $question->options[(int) $wrong->chosen_option_index] : null,
                'avg_time_ms' => $row ? (int) round((float) $row->avg_time_ms) : null,
                'wrong' => (int) ($row->wrong ?? 0),
                'timeouts' => (int) ($row->timeouts ?? 0),
                'focus_lost' => (int) ($row->focus_lost ?? 0),
            ];
        })->values()->all();
    }

    /**
     * Signed-in players from their stats rows; all guests share one row.
     *
     * @param  Builder<QuizRun>  $runs
     * @return array<int, array<string, mixed>>
     */
    private function perPlayer(Quiz $quiz, Builder $runs): array
    {
        $players = QuizUserStat::query()
            ->join('users', 'users.id', '=', 'quiz_user_stats.user_id')
            ->where('quiz_id', $quiz->id)
            ->orderByDesc('best_reached')
            ->orderByDesc('attempts')
            ->toBase()
            ->get(['users.name', 'attempts', 'best_reached', 'first_passed_at'])
            ->map(fn (object $row) => [
                'name' => (string) $row->name,
                'attempts' => (int) $row->attempts,
                'best_reached' => (int) $row->best_reached,
                'first_passed_at' => $row->first_passed_at ? substr((string) $row->first_passed_at, 0, 10) : null,
            ])
            ->values()
            ->all();

        $guests = (clone $runs)->whereNull('user_id');
        $guestRuns = (clone $guests)->count();

        if ($guestRuns > 0) {
            $firstPass = (clone $guests)->where('status', RunStatus::Passed)->min('finished_at');
            $players[] = [
                'name' => 'Guests',
                'attempts' => $guestRuns,
                'best_reached' => (int) (clone $guests)->max('reached'),
                'first_passed_at' => $firstPass ? substr((string) $firstPass, 0, 10) : null,
            ];
        }

        return $players;
    }
}
