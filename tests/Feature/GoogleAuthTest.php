<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function googleUser(array $overrides = []): GoogleUser
{
    return (new GoogleUser)->map([
        'id' => '1234567890',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'avatar' => 'https://example.com/ada.png',
        ...$overrides,
    ]);
}

it('creates the account on first sign-in', function () {
    Socialite::fake('google', googleUser());

    $this->get(route('auth.google.callback'))->assertRedirect('/');

    $user = User::sole();
    expect($user->only('google_id', 'name', 'email', 'avatar_url'))->toBe([
        'google_id' => '1234567890',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'avatar_url' => 'https://example.com/ada.png',
    ]);
    $this->assertAuthenticatedAs($user);
});

it('refreshes the name and avatar on every sign-in', function () {
    User::factory()->create(['google_id' => '1234567890', 'name' => 'Old Name', 'email' => 'ada@example.com']);
    Socialite::fake('google', googleUser(['name' => 'New Name', 'avatar' => 'https://example.com/new.png']));

    $this->get(route('auth.google.callback'));

    expect(User::sole())->name->toBe('New Name')->avatar_url->toBe('https://example.com/new.png');
});

it('sends guests to Google sign-in from signed-in pages', function () {
    $this->get(route('studio.index'))->assertRedirect(route('auth.google.redirect'));
});

it('never sends the email to the browser', function () {
    $this->actingAs(User::factory()->create(['email' => 'secret@example.com']));

    $this->get(route('home'))->assertOk()->assertDontSee('secret@example.com');
});

it('signs out', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});
