<?php

namespace Database\Factories;

use App\Enums\QuizMode;
use App\Enums\QuizStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * A published, listed Strict quiz. Add questions with `withQuestions()`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'mode' => QuizMode::Strict,
            'seconds_per_question' => 5,
            'status' => QuizStatus::Published,
            'is_listed' => true,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => QuizStatus::Draft, 'published_at' => null]);
    }

    public function unpublished(): static
    {
        return $this->state(['status' => QuizStatus::Unpublished]);
    }

    public function casual(): static
    {
        return $this->state(['mode' => QuizMode::Casual]);
    }

    public function withQuestions(int $count = 5): static
    {
        return $this->has(
            Question::factory()->count($count)->sequence(fn ($sequence) => ['position' => $sequence->index]),
        );
    }
}
