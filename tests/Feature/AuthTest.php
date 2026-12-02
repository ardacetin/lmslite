<?php

use App\Models\User;

it('registers a new learner with the student role', function () {
    $this->post(route('register'), [
        'name' => 'Ali Veli', 'email' => 'ali@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
    ])->assertRedirect('/dashboard');

    $user = User::where('email', 'ali@example.com')->first();
    expect($user->hasRole('student'))->toBeTrue()->and($user->username)->toBe('aliveli');
});

it('logs in and out', function () {
    $user = userWithRole();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'));
    $this->assertGuest();
});

it('switches the interface language', function () {
    $this->post(route('locale.update'), ['locale' => 'en'])->assertRedirect();
    $this->get(route('login'))->assertSee('Welcome back');

    $this->post(route('locale.update'), ['locale' => 'tr']);
    $this->get(route('login'))->assertSee('Tekrar hoş geldiniz');
});

it('updates the profile', function () {
    $user = userWithRole();
    $this->actingAs($user)->put(route('settings.profile.update'), [
        'name' => 'Yeni Ad', 'username' => 'yeniad', 'email' => $user->email, 'locale' => 'en', 'headline' => 'Dev',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->username)->toBe('yeniad');
    $this->get(route('profile.show', 'yeniad'))->assertOk()->assertSee('Dev');
});
