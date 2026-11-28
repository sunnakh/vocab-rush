<?php

namespace App\Http\Middleware;

use App\Enums\QuizStatus;
use App\Models\QuizUserStat;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Only public fields: the email is never sent to the browser.
            'auth' => ['user' => $user?->only('id', 'name', 'avatar_url')],
            'recentPlays' => fn () => $user === null ? [] : QuizUserStat::query()
                ->with(['quiz' => fn ($q) => $q->select('id', 'ulid', 'title', 'status')->withCount('questions')])
                ->where('user_id', $user->id)
                ->latest('last_played_at')
                ->limit(5)
                ->get()
                ->map(fn (QuizUserStat $stat) => [
                    'ulid' => $stat->quiz->ulid,
                    'title' => $stat->quiz->title,
                    'passed' => $stat->passed,
                    'best_reached' => $stat->best_reached,
                    'question_count' => $stat->quiz->questions_count,
                    'available' => $stat->quiz->status === QuizStatus::Published,
                ]),
        ];
    }
}
