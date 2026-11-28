<?php

namespace App\Http\Controllers;

use App\Enums\QuizMode;
use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\QuizUserStat;
use App\Models\User;
use App\Support\QuizCard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExploreController extends Controller
{
    private const SORTS = ['popular' => 'upvotes_count', 'played' => 'runs_count', 'newest' => 'published_at'];

    public function __invoke(Request $request): Response
    {
        $filters = [
            'sort' => array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'popular',
            'mode' => in_array($request->query('mode'), ['strict', 'casual'], true) ? $request->query('mode') : null,
            'search' => trim((string) $request->query('search')),
        ];

        $quizzes = Quiz::query()
            ->where('status', QuizStatus::Published)
            ->where('is_listed', true)
            ->when($filters['mode'], fn ($q, $mode) => $q->where('mode', $mode))
            ->when($filters['search'], function ($q, $search) {
                // lower() on both sides: LIKE is case-sensitive on PostgreSQL but not on SQLite.
                $term = '%'.mb_strtolower(addcslashes($search, '%_\\')).'%';
                $q->where(fn ($q) => $q->whereRaw('lower(title) like ?', [$term])->orWhereRaw('lower(description) like ?', [$term]));
            })
            ->with('creator:id,google_id,name,avatar_url')
            ->withCount('questions')
            ->orderByDesc(self::SORTS[$filters['sort']])
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString()
            ->through(fn (Quiz $quiz) => QuizCard::from($quiz));

        return Inertia::render('Explore', [
            'quizzes' => $quizzes,
            'filters' => $filters,
            'featured' => $filters['search'] === '' ? $this->featured() : null,
            'player' => $filters['search'] === '' && $request->user() ? $this->player($request->user()) : null,
        ]);
    }

    /**
     * The signed-in landing panel: the quiz to play next, the player's record, and totals for
     * the quizzes they made (null when they have made none). Only the viewer's own data.
     *
     * @return array{
     *     next: array{ulid: string, title: string, question_count: int, best_reached: int, attempts: int}|null,
     *     record: array{played: int, passed: int, runs: int},
     *     creator: array{published: int, plays: int}|null,
     * }
     */
    private function player(User $user): array
    {
        $stats = QuizUserStat::query()
            ->where('user_id', $user->id)
            ->with(['quiz' => fn ($q) => $q->select('id', 'ulid', 'title', 'status')->withCount('questions')])
            ->latest('last_played_at')
            ->get();

        // The latest quiz they haven't passed yet, or else one they haven't played.
        $unpassed = $stats->first(fn (QuizUserStat $stat) => ! $stat->passed && $stat->quiz->status === QuizStatus::Published);
        $next = $unpassed
            ? [
                'ulid' => $unpassed->quiz->ulid,
                'title' => $unpassed->quiz->title,
                'question_count' => $unpassed->quiz->questions_count,
                'best_reached' => $unpassed->best_reached,
                'attempts' => $unpassed->attempts,
            ]
            : $this->unplayed($user, $stats->pluck('quiz_id')->all());

        $own = Quiz::query()->where('user_id', $user->id);

        return [
            'next' => $next,
            'record' => [
                'played' => $stats->count(),
                'passed' => $stats->where('passed', true)->count(),
                'runs' => (int) $stats->sum('attempts'),
            ],
            'creator' => (clone $own)->exists()
                ? [
                    'published' => (clone $own)->where('status', QuizStatus::Published)->count(),
                    'plays' => (int) (clone $own)->where('status', QuizStatus::Published)->sum('runs_count'),
                ]
                : null,
        ];
    }

    /**
     * The most-played listed quiz the user hasn't played and didn't make.
     *
     * @param  array<int, int>  $playedIds
     * @return array{ulid: string, title: string, question_count: int, best_reached: int, attempts: int}|null
     */
    private function unplayed(User $user, array $playedIds): ?array
    {
        $quiz = Quiz::query()
            ->where('status', QuizStatus::Published)
            ->where('is_listed', true)
            ->where('user_id', '!=', $user->id)
            ->whereNotIn('id', $playedIds)
            ->withCount('questions')
            ->orderByDesc('runs_count')
            ->orderBy('id')
            ->first(['id', 'ulid', 'title']);

        return $quiz
            ? ['ulid' => $quiz->ulid, 'title' => $quiz->title, 'question_count' => $quiz->questions_count, 'best_reached' => 0, 'attempts' => 0]
            : null;
    }

    /**
     * The quiz behind the landing "Try a quiz" button: the longest-published listed Strict quiz,
     * which on a seeded database is the demo quiz. Null when there is none.
     *
     * @return array{ulid: string, title: string}|null
     */
    private function featured(): ?array
    {
        $quiz = Quiz::query()
            ->where('status', QuizStatus::Published)
            ->where('is_listed', true)
            ->where('mode', QuizMode::Strict)
            ->orderBy('published_at')
            ->orderBy('id')
            ->first(['ulid', 'title']);

        return $quiz ? ['ulid' => $quiz->ulid, 'title' => $quiz->title] : null;
    }
}
