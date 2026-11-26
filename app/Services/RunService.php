<?php

namespace App\Services;

use App\Enums\FailureReason;
use App\Enums\QuizMode;
use App\Enums\RunStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use App\Models\RunAnswer;
use App\Support\Player;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RunService
{
    public function start(Quiz $quiz, Player $player): QuizRun
    {
        return DB::transaction(function () use ($quiz, $player) {
            $now = now();
            $this->closeOpenRuns($quiz, $player, $now);

            $questions = $quiz->questions()->get(['id']);
            $strict = $quiz->mode === QuizMode::Strict;

            return QuizRun::create([
                'quiz_id' => $quiz->id,
                ...$player->columns(),
                'mode' => $quiz->mode,
                'question_order' => $questions->pluck('id')->shuffle()->values()->all(),
                'option_orders' => $strict
                    ? $questions->mapWithKeys(fn (Question $q) => [$q->id => Arr::shuffle([0, 1, 2, 3])])->all()
                    : null,
                'salt' => $strict ? null : Str::random(32),
                'status' => RunStatus::InProgress,
                'current_index' => 0,
                'reached' => 0,
                'current_issued_at' => $strict ? $now : null,
                'started_at' => $now,
            ]);
        });
    }

    /**
     * Casual payload: every question with its options in original order and a salted hash of the
     * correct option's text. The browser checks answers instantly; the server re-checks on submit.
     *
     * @return array<int, array{id: int, prompt: string, options: list<string>, answer_hash: string}>
     */
    public function casualQuestions(QuizRun $run): array
    {
        return Question::query()->whereIn('id', $run->question_order)->get()
            ->map(fn (Question $q) => [
                'id' => $q->id,
                'prompt' => $q->prompt,
                'options' => $q->options,
                'answer_hash' => hash('sha256', $run->salt.':'.$q->id.':'.$q->options[(int) $q->correct_option_index]),
            ])
            ->values()
            ->all();
    }

    /**
     * Re-checks a Casual answer log against the real answers and derives pass or fail. Reported
     * timings and timeout / focus-lost reasons are trusted (results are labelled self-reported).
     *
     * @param  list<array{question_id: int, chosen_option_index: int|null, reason: string|null, time_ms: int}>  $log
     * @return array<string, mixed>
     */
    public function submitCasual(QuizRun $run, Player $player, array $log): array
    {
        return DB::transaction(function () use ($run, $player, $log) {
            $now = now();
            $run = QuizRun::query()->whereKey($run->id)->lockForUpdate()->firstOrFail();

            abort_unless($run->isInProgress(), 409, 'This run was already submitted.');

            if (! $run->quiz->isPlayableBy($player->user)) {
                $this->finish($run, RunStatus::Abandoned, null, $now);

                return ['result' => 'abandoned'];
            }

            $questions = Question::query()->whereIn('id', $run->question_order)->get()->keyBy('id');
            $ids = array_column($log, 'question_id');

            abort_if(
                array_diff($ids, $questions->keys()->all()) !== [] || count($ids) !== count(array_unique($ids)),
                422,
                'The answer log has unknown or repeated questions.',
            );

            $limitMs = $this->limitMs($run->quiz);
            $failure = null;

            foreach ($log as $entry) {
                abort_if($failure !== null, 422, 'The answer log continues after the run ended.');

                /** @var Question $question */
                $question = $questions[$entry['question_id']];
                $chosen = $entry['reason'] === null ? $entry['chosen_option_index'] : null;
                $failure = match (true) {
                    $entry['reason'] !== null => FailureReason::from($entry['reason']),
                    $chosen !== $question->correct_option_index => FailureReason::WrongAnswer,
                    $entry['time_ms'] > $limitMs => FailureReason::Timeout,
                    default => null,
                };

                RunAnswer::create([
                    'quiz_run_id' => $run->id,
                    'question_id' => $question->id,
                    'chosen_option_index' => $chosen,
                    'is_correct' => $failure === null,
                    'failure_reason' => $failure,
                    'time_ms' => $entry['time_ms'],
                ]);

                if ($failure === null) {
                    $run->reached++;
                }
            }

            abort_if($failure === null && $run->reached < $questions->count(), 422, 'The answer log is incomplete.');

            return $this->finish($run, $failure === null ? RunStatus::Passed : RunStatus::Failed, $failure, $now);
        });
    }

    /**
     * Judges the answer to the current Strict question. The server clock decides timing.
     *
     * @return array<string, mixed>
     */
    public function answerStrict(QuizRun $run, Player $player, int $index, ?int $displayedIndex, ?FailureReason $reason): array
    {
        return DB::transaction(function () use ($run, $player, $index, $displayedIndex, $reason) {
            $now = now();
            $run = QuizRun::query()->whereKey($run->id)->lockForUpdate()->firstOrFail();

            // Duplicate, stale and concurrent requests stop here without changing anything.
            abort_unless($run->isInProgress() && $index === $run->current_index, 409, 'This question was already answered.');

            if (! $run->quiz->isPlayableBy($player->user)) {
                $this->finish($run, RunStatus::Abandoned, null, $now);

                return ['result' => 'abandoned'];
            }

            /** @var Question $question */
            $question = Question::query()->findOrFail($run->question_order[$run->current_index]);
            $elapsedMs = $now->getTimestampMs() - $run->current_issued_at->getTimestampMs();
            $chosen = null;

            if ($elapsedMs > $this->limitMs($run->quiz)) {
                $reason = FailureReason::Timeout;
            } elseif ($reason === null) {
                $chosen = $run->option_orders[$question->id][$displayedIndex ?? throw new InvalidArgumentException('An answer needs a displayed index or a reason.')];
                $reason = $chosen === $question->correct_option_index ? null : FailureReason::WrongAnswer;
            }

            RunAnswer::create([
                'quiz_run_id' => $run->id,
                'question_id' => $question->id,
                'chosen_option_index' => $chosen,
                'is_correct' => $reason === null,
                'failure_reason' => $reason,
                'time_ms' => max(0, $elapsedMs),
            ]);

            if ($reason !== null) {
                return $this->finish($run, RunStatus::Failed, $reason, $now);
            }

            $run->reached++;

            if ($run->current_index === count($run->question_order) - 1) {
                return $this->finish($run, RunStatus::Passed, null, $now);
            }

            $run->current_index++;
            $run->current_issued_at = $now;
            $run->save();

            return ['result' => 'correct', 'question' => $this->strictQuestion($run)];
        });
    }

    /**
     * The current Strict question as displayed: shuffled options, no answer data.
     *
     * @return array{index: int, prompt: string, options: list<string>}
     */
    public function strictQuestion(QuizRun $run): array
    {
        /** @var Question $question */
        $question = Question::query()->findOrFail($run->question_order[$run->current_index]);

        return [
            'index' => $run->current_index,
            'prompt' => $question->prompt,
            'options' => array_map(fn (int $original) => $question->options[$original], $run->option_orders[$question->id]),
        ];
    }

    /** Answers received later than this after the question was issued count as a timeout. */
    public function limitMs(Quiz $quiz): int
    {
        return $quiz->seconds_per_question * 1000 + (int) config('quiz.grace_ms');
    }

    /**
     * Closes the player's open runs on this quiz before a new one starts. A Strict run whose
     * current question is already past its deadline is a timeout; anything else is abandoned.
     */
    private function closeOpenRuns(Quiz $quiz, Player $player, CarbonInterface $now): void
    {
        $open = QuizRun::query()
            ->where('quiz_id', $quiz->id)
            ->where($player->columns())
            ->where('status', RunStatus::InProgress)
            ->lockForUpdate()
            ->get();

        foreach ($open as $run) {
            $expired = $run->mode === QuizMode::Strict
                && $now->getTimestampMs() - $run->current_issued_at->getTimestampMs() > $this->limitMs($quiz);

            if ($expired) {
                RunAnswer::create([
                    'quiz_run_id' => $run->id,
                    'question_id' => $run->question_order[$run->current_index],
                    'is_correct' => false,
                    'failure_reason' => FailureReason::Timeout,
                    'time_ms' => $quiz->seconds_per_question * 1000,
                ]);
            }

            $this->finish($run, $expired ? RunStatus::Failed : RunStatus::Abandoned, $expired ? FailureReason::Timeout : null, $now);
        }
    }

    /**
     * End-of-run bookkeeping. Callers hold the run's row lock inside a transaction, so this runs once per run.
     *
     * @return array<string, mixed>
     */
    public function finish(QuizRun $run, RunStatus $status, ?FailureReason $reason, CarbonInterface $now): array
    {
        $run->fill([
            'status' => $status,
            'failure_reason' => $reason,
            'finished_at' => $now,
            'current_issued_at' => null,
        ])->save();

        $result = [
            'result' => $status->value,
            'reason' => $reason?->value,
            'reached' => $run->reached,
            'total' => count($run->question_order),
        ];

        // The creator's own runs, including draft test plays, never count anywhere.
        if ($run->isByCreator()) {
            return $result;
        }

        $passed = $status === RunStatus::Passed;

        Quiz::query()->whereKey($run->quiz_id)->incrementEach([
            'runs_count' => 1,
            'reached_sum' => $run->reached,
            'passes_count' => $passed ? 1 : 0,
        ]);

        if ($run->user_id === null) {
            return $result;
        }

        QuizUserStat::query()->insertOrIgnore([
            'user_id' => $run->user_id,
            'quiz_id' => $run->quiz_id,
            'last_played_at' => $now,
        ]);

        $stats = QuizUserStat::query()
            ->where(['user_id' => $run->user_id, 'quiz_id' => $run->quiz_id])
            ->lockForUpdate()
            ->firstOrFail();

        $stats->attempts++;
        $stats->best_reached = max($stats->best_reached, $run->reached);
        $stats->last_played_at = $now;

        if ($passed && ! $stats->passed) {
            $stats->passed = true;
            $stats->first_passed_at = $now;
        }

        $stats->save();

        return [...$result, 'attempt' => $stats->attempts, 'best' => $stats->best_reached];
    }
}
