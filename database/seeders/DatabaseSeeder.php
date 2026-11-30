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
        $official = $this->creator(User::OFFICIAL_GOOGLE_ID, 'Vocab Rush', 'demo-creator@vocab-rush.test');
        $lexiLab = $this->creator('demo-lexi-lab', 'Lexi Lab', 'lexi-lab@vocab-rush.test');
        $wordNerd = $this->creator('demo-word-nerd', 'Word Nerd', 'word-nerd@vocab-rush.test');

        // Seeded first, so it stays the oldest Strict quiz behind the landing "Try a quiz" button.
        $strict = $this->quiz($official, QuizMode::Strict, 'Tricky English Words', 'Pick the meaning. One mistake and the run is over.', 6, [
            ['Ephemeral', ['Lasting a very short time', 'Extremely large', 'Related to the sea', 'Easily angered']],
            ['Ubiquitous', ['Found everywhere', 'Impossible to see', 'Very old', 'Hard to please']],
            ['Laconic', ['Using very few words', 'Full of energy', 'Easily fooled', 'Lacking colour']],
            ['Gregarious', ['Fond of company', 'Very greedy', 'Slow-moving', 'Highly decorated']],
            ['Obfuscate', ['Make unclear', 'Make larger', 'Make official', 'Make smooth']],
            ['Candid', ['Honest and direct', 'Sweet-tasting', 'Very careful', 'Easily broken']],
            ['Mitigate', ['Make less severe', 'Move abroad', 'Copy exactly', 'Argue loudly']],
            ['Pragmatic', ['Dealing with things practically', 'Speaking many languages', 'Overly proud', 'Hard to predict']],
        ]);

        $casual = $this->quiz($official, QuizMode::Casual, 'Everyday Synonyms', 'Find the closest synonym. Answers are checked in your browser.', 8, [
            ['Happy', ['Glad', 'Tired', 'Angry', 'Quiet']],
            ['Begin', ['Start', 'Finish', 'Borrow', 'Forget']],
            ['Rapid', ['Fast', 'Heavy', 'Soft', 'Late']],
            ['Assist', ['Help', 'Hide', 'Doubt', 'Ignore']],
            ['Enormous', ['Huge', 'Tiny', 'Narrow', 'Empty']],
            ['Purchase', ['Buy', 'Sell', 'Lend', 'Lose']],
        ]);

        $this->quiz($official, QuizMode::Strict, 'Academic Word List', 'Words you meet in essays and lectures. Pick the meaning.', 8, [
            ['Analyse', ['Examine in detail', 'Ignore completely', 'Repeat exactly', 'Guess quickly']],
            ['Hypothesis', ['A proposed explanation to test', 'A proven law', 'A final summary', 'A list of sources']],
            ['Significant', ['Important enough to matter', 'Slightly unusual', 'Hard to read', 'Recently changed']],
            ['Infer', ['Conclude from evidence', 'Refuse to accept', 'Make worse', 'Write down']],
            ['Ambiguous', ['Open to more than one meaning', 'Very ambitious', 'Completely clear', 'Spoken aloud']],
            ['Empirical', ['Based on observation', 'Based on opinion', 'Related to an empire', 'Purely theoretical']],
            ['Coherent', ['Logical and consistent', 'Very loud', 'Easily broken', 'Copied from others']],
            ['Allocate', ['Distribute for a purpose', 'Find by searching', 'Speak in favour of', 'Remove completely']],
            ['Subsequent', ['Coming after', 'Coming before', 'Happening together', 'Never happening']],
            ['Concise', ['Brief but complete', 'Very detailed', 'Carefully hidden', 'Widely known']],
        ]);

        $this->quiz($official, QuizMode::Strict, 'IELTS Synonyms', 'Five seconds a word. Find the closest synonym.', 5, [
            ['Crucial', ['Essential', 'Optional', 'Ordinary', 'Harmful']],
            ['Decline', ['Decrease', 'Expand', 'Arrive', 'Approve']],
            ['Obtain', ['Acquire', 'Abandon', 'Explain', 'Delay']],
            ['Sufficient', ['Enough', 'Excessive', 'Rare', 'Ancient']],
            ['Approximately', ['Roughly', 'Exactly', 'Rarely', 'Suddenly']],
            ['Diminish', ['Reduce', 'Enlarge', 'Polish', 'Confirm']],
            ['Inevitable', ['Unavoidable', 'Unlikely', 'Invisible', 'Uncertain']],
            ['Demonstrate', ['Show', 'Hide', 'Destroy', 'Borrow']],
        ]);

        $this->quiz($official, QuizMode::Casual, 'Opposites Sprint', 'Pick the opposite. Watch out for the synonyms.', 4, [
            ['Generous', ['Selfish', 'Kind', 'Wealthy', 'Famous']],
            ['Ancient', ['Modern', 'Ruined', 'Sacred', 'Distant']],
            ['Expand', ['Shrink', 'Grow', 'Spread', 'Stretch']],
            ['Reluctant', ['Eager', 'Unwilling', 'Hesitant', 'Silent']],
            ['Scarce', ['Plentiful', 'Rare', 'Scary', 'Small']],
            ['Victory', ['Defeat', 'Triumph', 'Battle', 'Glory']],
        ]);

        $this->quiz($lexiLab, QuizMode::Strict, 'Phrasal Verbs', 'Common phrasal verbs. Pick what each one means.', 7, [
            ['Put off', ['Postpone', 'Tolerate', 'Mention', 'Invent']],
            ['Give up', ['Stop trying', 'Distribute', 'Return', 'Reveal']],
            ['Look into', ['Investigate', 'Admire', 'Despise', 'Wait eagerly for']],
            ['Run out of', ['Have none left', 'Meet by chance', 'Escape from', 'Criticise']],
            ['Turn down', ['Refuse', 'Arrive', 'Become', 'Visit']],
            ['Carry on', ['Continue', 'Perform', 'Recover', 'Argue']],
            ['Figure out', ['Understand', 'Exercise', 'Decorate', 'Exaggerate']],
            ['Call off', ['Cancel', 'Phone back', 'Shout loudly', 'Visit']],
        ]);

        $this->quiz($lexiLab, QuizMode::Casual, 'Everyday Idioms', 'What does the idiom really mean?', 8, [
            ['Break the ice', ['Start a conversation in an awkward situation', 'Cause trouble', 'Win easily', 'Fail suddenly']],
            ['A piece of cake', ['Very easy', 'A small reward', 'An unfair share', 'A late arrival']],
            ['Under the weather', ['Slightly ill', 'Very busy', 'Out of danger', 'Feeling proud']],
            ['Hit the books', ['Study hard', 'Get angry', 'Throw things away', 'Quit school']],
            ['Cost an arm and a leg', ['Be very expensive', 'Be very painful', 'Be very risky', 'Be very slow']],
            ['Let the cat out of the bag', ['Reveal a secret', 'Lose control', 'Set someone free', 'Make a mess']],
            ['Once in a blue moon', ['Very rarely', 'Every night', 'At midnight', 'When feeling sad']],
            ['On the fence', ['Undecided', 'In trouble', 'Very confident', 'Hiding']],
        ]);

        $this->quiz($lexiLab, QuizMode::Strict, 'Make or Do?', 'Pick the verb that completes the phrase.', 6, [
            ['___ a mistake', ['Make', 'Do', 'Take', 'Get']],
            ['___ your homework', ['Do', 'Make', 'Take', 'Give']],
            ['___ a decision', ['Make', 'Do', 'Give', 'Put']],
            ['___ a photo', ['Take', 'Make', 'Do', 'Put']],
            ['___ attention', ['Pay', 'Make', 'Do', 'Take']],
            ['___ someone a favour', ['Do', 'Make', 'Take', 'Pay']],
            ['___ a promise', ['Make', 'Do', 'Take', 'Put']],
            ['___ the bed', ['Make', 'Do', 'Take', 'Pay']],
        ]);

        $this->quiz($wordNerd, QuizMode::Casual, 'Business English Basics', 'Words from meetings, emails and reports.', 8, [
            ['Deadline', ['The latest time to finish', 'The start of a project', 'A line in a contract', 'A meeting agenda']],
            ['Revenue', ['Income a business earns', 'Money owed to suppliers', 'A tax refund', 'Office expenses']],
            ['Negotiate', ['Discuss to reach an agreement', 'Refuse an offer', 'Sign a contract alone', 'Advertise a product']],
            ['Stakeholder', ['Someone affected by a business', 'A bank loan', 'A storage room', 'A sales target']],
            ['Invoice', ['A bill requesting payment', 'A job advert', 'A thank-you letter', 'A company logo']],
            ['Outsource', ['Pay an outside company to do work', 'Sell abroad', 'Hire full-time staff', 'Close a branch']],
            ['Profit margin', ['Share of revenue kept as profit', 'Total sales', 'Size of the office', 'Number of employees']],
        ]);

        $this->quiz($wordNerd, QuizMode::Strict, 'Commonly Confused Words', 'They look alike. Pick the word that fits the meaning.', 7, [
            ['To influence something', ['Affect', 'Effect', 'Effort', 'Infect']],
            ['A result or consequence', ['Effect', 'Affect', 'Effort', 'Excess']],
            ['Not moving', ['Stationary', 'Stationery', 'Sanctuary', 'Statutory']],
            ['Paper, pens and envelopes', ['Stationery', 'Stationary', 'Statuary', 'Sanitary']],
            ['To agree to receive', ['Accept', 'Except', 'Expect', 'Access']],
            ['A recommendation (noun)', ['Advice', 'Advise', 'Advance', 'Device']],
            ['A basic truth or rule', ['Principle', 'Principal', 'Prince', 'Practice']],
            ['Not tight', ['Loose', 'Lose', 'Lost', 'Lease']],
        ]);

        $this->command?->info('Strict demo quiz: '.route('quizzes.show', $strict));
        $this->command?->info('Casual demo quiz: '.route('quizzes.show', $casual));
    }

    /** updateOrCreate keeps the same account (and its quizzes and stats) on a rerun, only renaming it. */
    private function creator(string $googleId, string $name, string $email): User
    {
        return User::query()->updateOrCreate(['email' => $email], ['google_id' => $googleId, 'name' => $name]);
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
