<?php

namespace App\Http\Controllers;

use App\Enums\QuizStatus;
use App\Models\QuizUserStat;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlaysController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $plays = QuizUserStat::query()
            ->where('user_id', $request->user()->id)
            ->with(['quiz' => fn ($q) => $q->select('id', 'ulid', 'title', 'status')->withCount('questions')])
            ->latest('last_played_at')
            ->get()
            ->map(fn (QuizUserStat $stat) => [
                'ulid' => $stat->quiz->ulid,
                'title' => $stat->quiz->title,
                'available' => $stat->quiz->status === QuizStatus::Published,
                'question_count' => $stat->quiz->questions_count,
                'attempts' => $stat->attempts,
                'best_reached' => $stat->best_reached,
                'passed' => $stat->passed,
                'first_passed_at' => $stat->first_passed_at?->toDateString(),
            ]);

        return Inertia::render('Plays', ['plays' => $plays]);
    }
}
