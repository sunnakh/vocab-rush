<?php

namespace App\Models;

use App\Enums\FailureReason;
use Illuminate\Database\Eloquent\Attributes\DateFormat;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $quiz_run_id
 * @property int $question_id
 * @property int|null $chosen_option_index original index, not the displayed one
 * @property bool $is_correct
 * @property FailureReason|null $failure_reason
 * @property int $time_ms
 */
#[Unguarded]
#[DateFormat('Y-m-d H:i:s.v')]
class RunAnswer extends Model
{
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'failure_reason' => FailureReason::class,
        ];
    }
}
