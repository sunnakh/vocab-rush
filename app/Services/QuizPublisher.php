<?php

namespace App\Services;

use App\Enums\QuizStatus;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuizPublisher
{
    /**
     * The PRD publish rules. Drafts may be incomplete; a quiz must pass these to be published or test-played.
     *
     * @throws ValidationException
     */
    public function assertPublishable(Quiz $quiz): void
    {
        $questions = $quiz->questions()->get();
        $errors = [];

        if ($questions->count() < 5 || $questions->count() > 15) {
            $errors['questions'] = 'A quiz needs 5 to 15 questions.';
        }

        if ($quiz->seconds_per_question < 2 || $quiz->seconds_per_question > 10) {
            $errors['seconds_per_question'] = 'The timer must be 2 to 10 seconds.';
        }

        foreach ($questions->values() as $i => $question) {
            if ($problem = $this->problemWith($question)) {
                $errors["questions.$i"] = 'Question '.($i + 1).": $problem";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function publish(Quiz $quiz, bool $listed): void
    {
        $this->assertPublishable($quiz);

        $quiz->update([
            'status' => QuizStatus::Published,
            'is_listed' => $listed,
            'published_at' => $quiz->published_at ?? now(),
        ]);
    }

    /** A fresh draft with the same content and no runs, analytics or votes. */
    public function duplicate(Quiz $quiz): Quiz
    {
        return DB::transaction(function () use ($quiz) {
            $copy = Quiz::create([
                'user_id' => $quiz->user_id,
                'title' => Str::limit($quiz->title, 73, '').' (copy)',
                'description' => $quiz->description,
                'mode' => $quiz->mode,
                'seconds_per_question' => $quiz->seconds_per_question,
            ]);

            foreach ($quiz->questions as $question) {
                $copy->questions()->create($question->only('position', 'prompt', 'options', 'correct_option_index'));
            }

            return $copy;
        });
    }

    private function problemWith(Question $question): ?string
    {
        if (trim($question->prompt) === '') {
            return 'the prompt is empty.';
        }

        $options = array_map(fn ($option) => trim((string) $option), $question->options);

        if (count($options) !== 4 || in_array('', $options, true)) {
            return 'it needs 4 non-empty options.';
        }

        if (count(array_unique(array_map(mb_strtolower(...), $options))) !== 4) {
            return 'the options must be different from each other.';
        }

        if ($question->correct_option_index === null) {
            return 'pick the correct option.';
        }

        return null;
    }
}
