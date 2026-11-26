<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoteController extends Controller
{
    /**
     * Toggles the viewer's upvote. The vote row and `upvotes_count` change in one transaction.
     */
    public function __invoke(Request $request, Quiz $quiz): RedirectResponse
    {
        $user = $request->user();

        abort_unless($quiz->isPublished() && $quiz->is_listed, 404);
        abort_if($quiz->isCreatedBy($user), 403, 'You cannot vote on your own quiz.');

        DB::transaction(function () use ($user, $quiz) {
            $deleted = QuizVote::query()->where(['user_id' => $user->id, 'quiz_id' => $quiz->id])->delete();

            if ($deleted > 0) {
                Quiz::query()->whereKey($quiz->id)->decrement('upvotes_count');
            } elseif (QuizVote::query()->insertOrIgnore(['user_id' => $user->id, 'quiz_id' => $quiz->id, 'created_at' => now(), 'updated_at' => now()]) > 0) {
                Quiz::query()->whereKey($quiz->id)->increment('upvotes_count');
            }
        });

        return back();
    }
}
