<?php

use App\Enums\FailureReason;
use App\Enums\RunStatus;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\RunAnswer;
use App\Models\User;
use App\Services\RunService;

/** Records a finished run with one answer per reached question plus the failing one. */
function finishedRun(Quiz $quiz, ?User $user, ?string $guest, int $reached, ?FailureReason $reason, ?int $wrongPick = null): void
{
    $questions = $quiz->questions;
    $run = QuizRun::create([
        'quiz_id' => $quiz->id,
        'user_id' => $user?->id,
        'guest_token' => $guest,
        'mode' => $quiz->mode,
        'question_order' => $questions->pluck('id')->all(),
        'status' => RunStatus::InProgress,
        'reached' => $reached,
        'started_at' => now(),
    ]);

    foreach ($questions->take($reached) as $question) {
        RunAnswer::create(['quiz_run_id' => $run->id, 'question_id' => $question->id, 'chosen_option_index' => $question->correct_option_index, 'is_correct' => true, 'time_ms' => 1000]);
    }

    if ($reason) {
        RunAnswer::create(['quiz_run_id' => $run->id, 'question_id' => $questions[$reached]->id, 'chosen_option_index' => $wrongPick, 'is_correct' => false, 'failure_reason' => $reason, 'time_ms' => 3000]);
    }

    app(RunService::class)->finish($run, $reason ? RunStatus::Failed : RunStatus::Passed, $reason, now());
}

it('reports totals, per-question and per-player stats without the creator\'s runs', function () {
    $quiz = Quiz::factory()->withQuestions(5)->create();
    $quiz->questions->each->update(['correct_option_index' => 0]);
    $quiz->refresh();
    $alice = User::factory()->create(['name' => 'Alice']);

    finishedRun($quiz, $alice, null, 5, null);
    finishedRun($quiz, $alice, null, 0, FailureReason::WrongAnswer, 2);
    finishedRun($quiz, null, 'guest-1', 0, FailureReason::WrongAnswer, 2);
    finishedRun($quiz, null, 'guest-2', 0, FailureReason::Timeout);
    finishedRun($quiz, $quiz->creator, null, 0, FailureReason::FocusLost);

    $this->actingAs($quiz->creator)
        ->get(route('studio.quizzes.stats', $quiz))
        ->assertInertia(fn ($page) => $page
            ->component('studio/Stats')
            ->where('selfReported', false)
            ->where('totals.runs', 4)
            ->where('totals.unique_players', 3)
            ->where('totals.pass_rate', 0.25)
            ->where('questions.0.answered', 4)
            ->where('questions.0.correct_rate', 0.25)
            ->where('questions.0.most_picked_wrong', $quiz->questions[0]->options[2])
            ->where('questions.0.wrong', 2)
            ->where('questions.0.timeouts', 1)
            ->where('questions.0.focus_lost', 0)
            ->where('players.0.name', 'Alice')
            ->where('players.0.attempts', 2)
            ->where('players.0.best_reached', 5)
            ->where('players.1.name', 'Guests')
            ->where('players.1.attempts', 2)
            ->has('players', 2));

    expect($quiz->refresh()->runs_count)->toBe(4);
});

it('labels casual results as self-reported', function () {
    $quiz = Quiz::factory()->casual()->withQuestions(5)->create();

    $this->actingAs($quiz->creator)
        ->get(route('studio.quizzes.stats', $quiz))
        ->assertInertia(fn ($page) => $page->where('selfReported', true));
});
