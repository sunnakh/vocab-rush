<?php

namespace App\Http\Controllers;

use App\Enums\QuizMode;
use App\Enums\QuizStatus;
use App\Models\Quiz;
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
        ]);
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
