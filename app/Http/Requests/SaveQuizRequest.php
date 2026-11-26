<?php

namespace App\Http\Requests;

use App\Enums\QuizMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Draft saves check length limits only; completeness is checked on publish.
 */
class SaveQuizRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'mode' => ['required', Rule::enum(QuizMode::class)->only([QuizMode::Strict])],
            'seconds_per_question' => ['required', 'integer', 'between:2,10'],
            'questions' => ['present', 'array', 'max:15'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.prompt' => ['nullable', 'string', 'max:200'],
            'questions.*.options' => ['required', 'array', 'size:4'],
            'questions.*.options.*' => ['nullable', 'string', 'max:80'],
            'questions.*.correct_option_index' => ['nullable', 'integer', 'between:0,3'],
        ];
    }
}
