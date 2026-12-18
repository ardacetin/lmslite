<?php

namespace App\Actions\Fortify;

use App\Enums\Role;
use App\Models\User;
use App\Services\NewsletterService;
use App\Support\SignupFields;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        if (! setting('allow_signup')) {
            throw ValidationException::withMessages(['email' => __('Sign up is currently disabled.')]);
        }

        // Each sign up sends a welcome email, so limit sign ups per IP address.
        $key = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('Too many sign ups from this network. Please try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
        }

        $fields = SignupFields::active();

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
            ...SignupFields::rules($fields),
        ], [], SignupFields::attributes($fields))->validate();

        RateLimiter::hit($key, 3600);

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'locale' => app()->getLocale(),
        ]);

        // Sign ups while verification is not enforced are not asked to verify later.
        if (! User::verificationRequired()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        SignupFields::save($user, (array) ($input['extra'] ?? []), $fields);

        $user->assignRole(Role::Student->value);

        if (! empty($input['newsletter']) && setting('newsletter_enabled')) {
            rescue(fn () => app(NewsletterService::class)->subscribe($user->email, $user->name, $user, 'signup'));
        }

        return $user;
    }
}
