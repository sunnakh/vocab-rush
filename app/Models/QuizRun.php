<?php

namespace App\Models;

use App\Enums\FailureReason;
use App\Enums\QuizMode;
use App\Enums\RunStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\DateFormat;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property int $quiz_id
 * @property int|null $user_id
 * @property string|null $guest_token
 * @property QuizMode $mode
 * @property list<int> $question_order
 * @property array<int, list<int>>|null $option_orders question id => original option index per displayed slot
 * @property string|null $salt
 * @property int $current_index
 * @property CarbonInterface|null $current_issued_at
 * @property RunStatus $status
 * @property FailureReason|null $failure_reason
 * @property int $reached
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $finished_at
 * @property-read Quiz $quiz
 */
#[Unguarded]
#[DateFormat('Y-m-d H:i:s.v')]
class QuizRun extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return [
            'mode' => QuizMode::class,
            'status' => RunStatus::class,
            'failure_reason' => FailureReason::class,
            'question_order' => 'array',
            'option_orders' => 'array',
            'current_issued_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<RunAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(RunAnswer::class);
    }

    public function isInProgress(): bool
    {
        return $this->status === RunStatus::InProgress;
    }

    public function isByCreator(): bool
    {
        return $this->user_id !== null && $this->user_id === $this->quiz->user_id;
    }
}
