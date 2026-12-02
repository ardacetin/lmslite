<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(RoleSeeder::class))
    ->in('Feature');

function userWithRole(string ...$roles): User
{
    $user = User::factory()->create();
    $user->assignRole(array_merge(['student'], $roles));

    return $user;
}
