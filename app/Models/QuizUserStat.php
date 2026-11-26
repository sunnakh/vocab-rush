<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $quiz_id
 * @property int $attempts
 * @property int $best_reached
 * @property bool $passed
 * @property CarbonInterface|null $first_passed_at
 * @property CarbonInterface $last_played_at
 */
#[Unguarded]
#[WithoutTimestamps]
class QuizUserStat extends Model
{
    protected function casts(): array
    {
        return [
            'passed' => 'boolean',
            'first_passed_at' => 'datetime',
            'last_played_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }
}
