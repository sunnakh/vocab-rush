<?php

namespace App\Http\Controllers;

use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\QuizUserStat;
use App\Models\QuizVote;
use App\Services\Suggestions;
use App\Support\Player;
use App\Support\QuizCard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function show(Request $request, Quiz $quiz, Suggestions $suggestions): Response
    {
        $user = $request->user();
        $isCreator = $quiz->isCreatedBy($user);

        abort_if($quiz->status === QuizStatus::Draft && ! $isCreator, 404);

        if (! $quiz->isPlayableBy($user)) {
            return Inertia::render('quiz/Unavailable', ['title' => $quiz->title]);
        }

        $quiz->load('creator:id,name,avatar_url')->loadCount('questions');

        $myStats = $user === null ? null : QuizUserStat::query()
            ->where(['user_id' => $user->id, 'quiz_id' => $quiz->id])
            ->first(['attempts', 'best_reached', 'passed']);

        return Inertia::render('quiz/Show', [
            'quiz' => [
                'ulid' => $quiz->ulid,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'mode' => $quiz->mode->value,
                'is_listed' => $quiz->is_listed,
                'status' => $quiz->status->value,
                'seconds_per_question' => $quiz->seconds_per_question,
                'question_count' => $quiz->questions_count,
                'upvotes_count' => $quiz->upvotes_count,
                'runs_count' => $quiz->runs_count,
                'creator' => ['name' => $quiz->creator->name, 'avatar_url' => $quiz->creator->avatar_url],
            ],
            'stats' => $quiz->hasEnoughRuns()
                ? ['pass_rate' => $quiz->passRate(), 'avg_reached' => $quiz->avgReached()]
                : null,
            'myStats' => $myStats,
            'isCreator' => $isCreator,
            // Voting is for signed-in users, on published listed quizzes they did not create.
            'canVote' => $quiz->isPublished() && $quiz->is_listed && ! $isCreator,
            'hasVoted' => $user !== null && QuizVote::query()->where(['user_id' => $user->id, 'quiz_id' => $quiz->id])->exists(),
            'suggestions' => fn () => $suggestions->for($quiz, Player::fromRequest($request))->map(QuizCard::from(...)),
        ]);
    }
}
