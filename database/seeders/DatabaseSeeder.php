<?php

namespace Database\Seeders;

use App\Enums\QuizMode;
use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo content a reviewer can play as a guest, without setting up Google sign-in.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // updateOrCreate keeps the same account (and its quizzes and stats) on a rerun, only renaming it.
        $creator = User::query()->updateOrCreate(
            ['email' => 'demo-creator@vocab-rush.test'],
            ['google_id' => User::OFFICIAL_GOOGLE_ID, 'name' => 'Vocab Rush'],
        );

        $strict = $this->quiz($creator, QuizMode::Strict, 'Tricky English Words', 'Pick the meaning. One mistake and the run is over.', 6, [
            ['Ephemeral', ['Lasting a very short time', 'Extremely large', 'Related to the sea', 'Easily angered']],
            ['Ubiquitous', ['Found everywhere', 'Impossible to see', 'Very old', 'Hard to please']],
            ['Laconic', ['Using very few words', 'Full of energy', 'Easily fooled', 'Lacking colour']],
            ['Gregarious', ['Fond of company', 'Very greedy', 'Slow-moving', 'Highly decorated']],
            ['Obfuscate', ['Make unclear', 'Make larger', 'Make official', 'Make smooth']],
            ['Candid', ['Honest and direct', 'Sweet-tasting', 'Very careful', 'Easily broken']],
            ['Mitigate', ['Make less severe', 'Move abroad', 'Copy exactly', 'Argue loudly']],
            ['Pragmatic', ['Dealing with things practically', 'Speaking many languages', 'Overly proud', 'Hard to predict']],
        ]);

        $casual = $this->quiz($creator, QuizMode::Casual, 'Everyday Synonyms', 'Find the closest synonym. Answers are checked in your browser.', 8, [
            ['Happy', ['Glad', 'Tired', 'Angry', 'Quiet']],
            ['Begin', ['Start', 'Finish', 'Borrow', 'Forget']],
            ['Rapid', ['Fast', 'Heavy', 'Soft', 'Late']],
            ['Assist', ['Help', 'Hide', 'Doubt', 'Ignore']],
            ['Enormous', ['Huge', 'Tiny', 'Narrow', 'Empty']],
            ['Purchase', ['Buy', 'Sell', 'Lend', 'Lose']],
        ]);

        $this->command?->info('Strict demo quiz: '.route('quizzes.show', $strict));
        $this->command?->info('Casual demo quiz: '.route('quizzes.show', $casual));
    }

    /**
     * @param  list<array{0: string, 1: list<string>}>  $questions  each question's first option is the correct one
     */
    private function quiz(User $creator, QuizMode $mode, string $title, string $description, int $seconds, array $questions): Quiz
    {
        $quiz = Quiz::query()->firstOrCreate(
            ['user_id' => $creator->id, 'title' => $title],
            [
                'description' => $description,
                'mode' => $mode,
                'seconds_per_question' => $seconds,
                'status' => QuizStatus::Published,
                'is_listed' => true,
                'published_at' => now(),
            ],
        );

        if ($quiz->questions()->doesntExist()) {
            foreach ($questions as $position => [$prompt, $options]) {
                $quiz->questions()->create([
                    'position' => $position,
                    'prompt' => $prompt,
                    'options' => $options,
                    'correct_option_index' => 0,
                ]);
            }
        }

        return $quiz;
    }
}
