<?php

namespace App\Support;

use App\Http\Middleware\EnsureGuestToken;
use App\Models\QuizRun;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Whoever is playing: a signed-in user or a guest identified by their token. Exactly one is set.
 */
final readonly class Player
{
    private function __construct(
        public ?User $user,
        public ?string $guestToken,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $user = $request->user();

        if ($user instanceof User) {
            return new self($user, null);
        }

        return new self(null, (string) $request->attributes->get(EnsureGuestToken::COOKIE));
    }

    public function owns(QuizRun $run): bool
    {
        return $this->user !== null
            ? $run->user_id === $this->user->id
            : $run->user_id === null && $run->guest_token === $this->guestToken;
    }

    /** @return array{user_id: int|null, guest_token: string|null} */
    public function columns(): array
    {
        return ['user_id' => $this->user?->id, 'guest_token' => $this->guestToken];
    }
}
