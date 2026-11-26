<?php

namespace App\Support;

use App\Models\Quiz;

/**
 * The quiz card shown on Explore and in suggestions. Expects `creator` loaded and `questions_count`.
 */
final class QuizCard
{
    /** @return array<string, mixed> */
    public static function from(Quiz $quiz): array
    {
        return [
            'ulid' => $quiz->ulid,
            'title' => $quiz->title,
            'mode' => $quiz->mode->value,
            'question_count' => $quiz->questions_count,
            'seconds_per_question' => $quiz->seconds_per_question,
            'upvotes_count' => $quiz->upvotes_count,
            'runs_count' => $quiz->runs_count,
            'creator' => ['name' => $quiz->creator->name, 'avatar_url' => $quiz->creator->avatar_url],
        ];
    }
}
