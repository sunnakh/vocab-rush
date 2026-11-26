<?php

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

it('takes a quiz from Google sign-in to a guest play to creator analytics', function () {
    // The creator signs in with Google and creates a draft.
    Socialite::fake('google', (new GoogleUser)->map(['id' => '42', 'name' => 'Creator', 'email' => 'c@example.com', 'avatar' => null]));
    $this->get(route('auth.google.callback'));

    $this->post(route('studio.quizzes.store'), [
        'title' => 'Shared quiz',
        'mode' => 'strict',
        'seconds_per_question' => 5,
        'questions' => array_map(fn ($i) => ['prompt' => "Word $i", 'options' => ["Right $i", 'b', 'c', 'd'], 'correct_option_index' => 0], range(1, 5)),
    ])->assertSessionHasNoErrors();

    // It publishes the quiz as unlisted: playable by link, absent from Explore.
    $quiz = Quiz::sole();
    $this->post(route('studio.quizzes.publish', $quiz), ['is_listed' => false])->assertSessionHasNoErrors();
    $this->get(route('home'))->assertInertia(fn ($page) => $page->has('quizzes.data', 0));
    $link = route('quizzes.show', $quiz);

    // A guest opens the shared link and fails on the second question.
    Auth::logout();
    $this->get($link)->assertOk();
    $runId = $this->withCredentials()->withCookie('guest_token', 'guest-1')->postJson(route('runs.store', $quiz))->json('run.id');
    $run = QuizRun::find($runId);
    $correct = fn () => array_search(
        Question::find($run->refresh()->question_order[$run->current_index])->correct_option_index,
        $run->option_orders[$run->question_order[$run->current_index]],
        true,
    );

    $this->postJson(route('runs.answer', $run), ['index' => 0, 'displayed_index' => $correct()])->assertJsonPath('result', 'correct');
    $this->postJson(route('runs.answer', $run), ['index' => 1, 'displayed_index' => ($correct() + 1) % 4])->assertJsonPath('result', 'failed');

    // The creator sees the guest's run in the analytics.
    $this->actingAs($quiz->creator)
        ->get(route('studio.quizzes.stats', $quiz))
        ->assertInertia(fn ($page) => $page
            ->where('totals.runs', 1)
            ->where('totals.pass_rate', 0)
            ->where('players.0.name', 'Guests')
            ->where('players.0.best_reached', 1));
});
