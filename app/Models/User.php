<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Signed in with Google only. The name and avatar are public; the email is never shown.
 *
 * @property int $id
 * @property string $google_id
 * @property string $name
 * @property string $email
 * @property string|null $avatar_url
 * @property string|null $remember_token
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['google_id', 'name', 'email', 'avatar_url'])]
#[Hidden(['google_id', 'email', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** The seeder's account that owns the demo quizzes. It never signs in; quizzes show it as Vocab Rush. */
    public const OFFICIAL_GOOGLE_ID = 'demo-creator';

    /**
     * The public creator row on quiz cards and quiz pages. Expects `google_id` loaded.
     *
     * @return array{name: string, avatar_url: string|null, official: bool}
     */
    public function creatorProfile(): array
    {
        return [
            'name' => $this->name,
            'avatar_url' => $this->avatar_url,
            'official' => $this->google_id === self::OFFICIAL_GOOGLE_ID,
        ];
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }
}
