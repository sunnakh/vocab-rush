<?php

namespace App\Http\Controllers;

use App\Enums\FailureReason;
use App\Enums\QuizMode;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Services\RunService;
use App\Support\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RunController extends Controller
{
    public function __construct(private RunService $runs) {}

    public function store(Request $request, Quiz $quiz): JsonResponse
    {
        abort_unless($quiz->isPlayableBy($request->user()), 404);
        abort_if($quiz->questions()->doesntExist(), 422, 'This quiz has no questions yet.');

        $run = $this->runs->start($quiz, Player::fromRequest($request));

        $payload = [
            'run' => [
                'id' => $run->id,
                'mode' => $run->mode->value,
                'total' => count($run->question_order),
                'seconds_per_question' => $quiz->seconds_per_question,
            ],
        ];

        if ($run->mode === QuizMode::Strict) {
            $payload['question'] = $this->runs->strictQuestion($run);
        }

        return response()->json($payload, 201);
    }

    public function answer(Request $request, QuizRun $run): JsonResponse
    {
        $player = Player::fromRequest($request);
        abort_unless($player->owns($run), 404);
        abort_unless($run->mode === QuizMode::Strict, 409, 'Casual runs are submitted as a whole.');

        $data = $request->validate([
            'index' => ['required', 'integer', 'min:0'],
            'displayed_index' => ['required_without:reason', 'prohibits:reason', 'integer', 'between:0,3'],
            'reason' => ['required_without:displayed_index', Rule::in([FailureReason::Timeout->value, FailureReason::FocusLost->value])],
        ]);

        return response()->json($this->runs->answerStrict(
            $run,
            $player,
            (int) $data['index'],
            isset($data['displayed_index']) ? (int) $data['displayed_index'] : null,
            isset($data['reason']) ? FailureReason::from($data['reason']) : null,
        ));
    }
}
