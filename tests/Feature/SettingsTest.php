<?php

use App\Models\User;

it('shows the settings page to signed-in users only', function () {
    $this->get(route('settings'))->assertRedirect(route('auth.google.redirect'));

    $this->actingAs(User::factory()->create())
        ->get(route('settings'))
        ->assertInertia(fn ($page) => $page->component('Settings'));
});
