<?php

namespace App\Http\Controllers;

use App\Enums\QuizStatus;
use App\Http\Requests\SaveQuizRequest;
use App\Models\Quiz;
use App\Services\QuizPublisher;
use App\Services\QuizStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StudioController extends Controller
{
    public function __construct(private QuizPublisher $publisher) {}

    public function index(Request $request): Response
    {
        return Inertia::render('studio/Index', [
            'quizzes' => Quiz::query()
                ->where('user_id', $request->user()->id)
                ->withCount('questions')
                ->latest('updated_at')
                ->get()
                ->map(fn (Quiz $quiz) => [
                    'ulid' => $quiz->ulid,
                    'title' => $quiz->title,
                    'mode' => $quiz->mode->value,
                    'status' => $quiz->status->value,
                    'is_listed' => $quiz->is_listed,
                    'question_count' => $quiz->questions_count,
                    'runs_count' => $quiz->runs_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('studio/Edit', ['quiz' => null]);
    }

    public function store(SaveQuizRequest $request): RedirectResponse
    {
        $quiz = DB::transaction(function () use ($request) {
            $quiz = $request->user()->quizzes()->create($request->safe()->except('questions'));
            $this->syncQuestions($quiz, $request->validated('questions'));

            return $quiz;
        });

        return $this->done(to_route('studio.quizzes.edit', $quiz), 'Draft saved.');
    }

    public function edit(Quiz $quiz): Response
    {
        Gate::authorize('update', $quiz);

        return Inertia::render('studio/Edit', [
            'quiz' => [
                ...$quiz->only('ulid', 'title', 'description', 'seconds_per_question'),
                'mode' => $quiz->mode->value,
                'questions' => $quiz->questions->map->only('id', 'prompt', 'options', 'correct_option_index'),
            ],
        ]);
    }

    public function update(SaveQuizRequest $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('update', $quiz);

        DB::transaction(function () use ($request, $quiz) {
            $quiz->update($request->safe()->except('questions'));
            $this->syncQuestions($quiz, $request->validated('questions'));
        });

        return $this->done(back(), 'Draft saved.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        Gate::authorize('delete', $quiz);

        $quiz->delete();

        return $this->done(to_route('studio.index'), 'Draft deleted.');
    }

    public function publish(Request $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('publish', $quiz);

        $this->publisher->publish($quiz, $request->validate(['is_listed' => ['required', 'boolean']])['is_listed']);

        return $this->done(back(), 'Published.');
    }

    public function unpublish(Quiz $quiz): RedirectResponse
    {
        Gate::authorize('unpublish', $quiz);

        $quiz->update(['status' => QuizStatus::Unpublished]);

        return $this->done(back(), 'Unpublished.');
    }

    public function duplicate(Quiz $quiz): RedirectResponse
    {
        Gate::authorize('duplicate', $quiz);

        return $this->done(to_route('studio.quizzes.edit', $this->publisher->duplicate($quiz)), 'Copied as a new draft.');
    }

    public function stats(Quiz $quiz, QuizStats $stats): Response
    {
        Gate::authorize('manage', $quiz);

        return Inertia::render('studio/Stats', [
            'quiz' => ['ulid' => $quiz->ulid, 'title' => $quiz->title, 'mode' => $quiz->mode->value],
            ...$stats->for($quiz),
        ]);
    }

    private function done(RedirectResponse $response, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response;
    }

    /**
     * Saves the editor's question list in order: updates kept questions, creates new ones and
     * deletes the rest (cascading their test-play answers).
     *
     * @param  array<array-key, array<string, mixed>>  $questions
     */
    private function syncQuestions(Quiz $quiz, array $questions): void
    {
        $keep = [];

        foreach (array_values($questions) as $position => $data) {
            $attributes = [
                'position' => $position,
                'prompt' => (string) ($data['prompt'] ?? ''),
                'options' => array_map(fn ($option) => (string) $option, (array) $data['options']),
                'correct_option_index' => $data['correct_option_index'] ?? null,
            ];

            $question = isset($data['id']) ? $quiz->questions()->whereKey($data['id'])->first() : null;

            if ($question !== null) {
                $question->update($attributes);
            } else {
                $question = $quiz->questions()->create($attributes);
            }

            $keep[] = $question->id;
        }

        $quiz->questions()->whereNotIn('id', $keep)->delete();
    }
}
