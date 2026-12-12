<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('promotes an existing account without asking for a password', function () {
    $user = User::factory()->create(['email' => 'Arda@example.com']);

    $this->artisan('lms:admin', ['email' => 'arda@example.com'])
        ->expectsOutputToContain('is now an administrator')
        ->assertExitCode(0);

    expect($user->fresh()->isAdmin())->toBeTrue()
        ->and(User::count())->toBe(1);
});

it('creates a new administrator with the given password', function () {
    $this->artisan('lms:admin', ['email' => 'new@example.com', '--name' => 'Yeni Yönetici', '--password' => 'secret-pass-123'])
        ->assertExitCode(0);

    $user = User::where('email', 'new@example.com')->firstOrFail();
    expect($user->isAdmin())->toBeTrue()->and($user->name)->toBe('Yeni Yönetici');
});

it('rejects an address with an option glued onto it', function () {
    $this->artisan('lms:admin', ['email' => 'arda@example.com--name=Arda Çetin', '--password' => 'secret-pass-123'])
        ->expectsOutputToContain('is not a valid email address')
        ->assertExitCode(1);

    expect(User::count())->toBe(0);
});
