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
    // A pasted command can glue the next option onto the address (e.g. "me@x.com--name=…").
    $email = trim($email);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $this->error("\"{$email}\" is not a valid email address. Nothing was changed.");

        return 1;
    }

    $existing = User::whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first();
    $password = $existing ? null : ($this->option('password') ?: $this->secret('Password'));
    if (! $existing && blank($password)) {
        $this->error('A password is required for a new account.');

        return 1;
    }

    $user = $existing ?? User::create([
        'email' => $email,
        'name' => $this->option('name'),
        'password' => Hash::make($password),
    ]);
    $user->syncRoles(array_unique(array_merge($user->getRoleNames()->all(), ['admin', 'student'])));
    $this->info("{$user->email} is now an administrator.");

    return 0;
})->purpose('Create (or promote) an administrator account');

Schedule::command('lms:send-lifecycle-emails')->hourly()->withoutOverlapping();
Schedule::command('lms:send-newsletters')->everyMinute()->withoutOverlapping();
