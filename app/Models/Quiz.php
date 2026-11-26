<?php

namespace App\Models;

use App\Enums\QuizMode;
use App\Enums\QuizStatus;
use Carbon\CarbonInterface;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property QuizMode $mode
 * @property int $seconds_per_question
 * @property QuizStatus $status
 * @property bool $is_listed
 * @property CarbonInterface|null $published_at
 * @property int $upvotes_count
 * @property int $runs_count
 * @property int $passes_count
 * @property int $reached_sum
 * @property-read User $creator
 * @property-read Collection<int, Question> $questions
 */
#[Unguarded]
#[RouteKey('ulid')]
class Quiz extends Model
{
    /** @use HasFactory<QuizFactory> */
    use HasFactory, HasUlids;

    /**
     * Only the public `ulid` column is a ULID; `id` stays an auto-increment key.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'mode' => QuizMode::class,
            'status' => QuizStatus::class,
            'is_listed' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    /** @return HasMany<QuizRun, $this> */
    public function runs(): HasMany
    {
        return $this->hasMany(QuizRun::class);
    }

    public function isPublished(): bool
    {
        return $this->status === QuizStatus::Published;
    }

    public function isCreatedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }

    /** Published quizzes are playable by anyone; drafts and unpublished ones only by their creator. */
    public function isPlayableBy(?User $user): bool
    {
        return $this->isPublished() || $this->isCreatedBy($user);
    }

    public function hasEnoughRuns(): bool
    {
        return $this->runs_count >= config('quiz.min_counted_runs');
    }

    public function passRate(): ?float
    {
        return $this->hasEnoughRuns() ? $this->passes_count / $this->runs_count : null;
    }

    public function avgReached(): ?float
    {
        return $this->hasEnoughRuns() ? $this->reached_sum / $this->runs_count : null;
    }
}
