<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('lms:admin {email} {--name=Admin} {--password=}', function (string $email) {
    $password = $this->option('password') ?: $this->secret('Password');
    $user = User::firstOrCreate(
        ['email' => $email],
        ['name' => $this->option('name'), 'password' => Hash::make($password)],
    );
    $user->syncRoles(array_unique(array_merge($user->getRoleNames()->all(), ['admin', 'student'])));
    $this->info("{$user->email} is now an administrator.");
})->purpose('Create (or promote) an administrator account');

Schedule::command('lms:send-lifecycle-emails')->hourly()->withoutOverlapping();
