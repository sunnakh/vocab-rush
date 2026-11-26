<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'position' => 0,
            'prompt' => fake()->sentence(),
            'options' => array_map(fn (int $i) => fake()->word().' '.$i, [1, 2, 3, 4]),
            'correct_option_index' => fake()->numberBetween(0, 3),
        ];
    }
}
