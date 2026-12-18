<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Resources\Api\EnrollmentResource;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Services\LifecycleMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends ApiController
{
    public function index(Request $request)
    {
        [$filters, $perPage] = $this->listQuery($request, [
            'email' => ['sometimes', 'string', 'max:255'],
            'updated_since' => ['sometimes', 'date'],
        ]);

        $users = User::query()->with('roles')
            ->when($filters['email'] ?? null, fn ($q, $email) => $q->where('email', mb_strtolower(trim($email))))
            ->when($filters['updated_since'] ?? null, fn ($q, $since) => $q->where('updated_at', '>=', Carbon::parse($since)))
            ->orderBy('id')
            ->paginate($perPage)->withQueryString();

        return UserResource::collection($users);
    }

    public function show(User $user)
    {
        return new UserResource($user->load('roles'));
    }

    /** Create a learner. With `send_welcome`, they get the invitation email to choose a password. */
    public function store(Request $request, LifecycleMailer $mailer)
    {
        $request->merge(['email' => is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : $request->input('email')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'send_welcome' => ['sometimes', 'boolean'],
        ]);

        $user = User::create(['name' => trim($data['name']), 'email' => $data['email'], 'password' => Hash::make(Str::random(48))]);
        // Created by an integration on the organisation's behalf: the address does not need a separate confirmation.
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole(Role::Student->value);

        $welcomeSent = null;
        if ($request->boolean('send_welcome')) {
            $welcomeSent = $mailer->invitation($user);
        }

        return (new UserResource($user->load('roles')))
            ->additional(['meta' => ['welcome_email_sent' => $welcomeSent]])
            ->response()->setStatusCode(201);
    }

    /** Progress in every course the user is enrolled in. */
    public function progress(Request $request, User $user)
    {
        [, $perPage] = $this->listQuery($request);

        return EnrollmentResource::collection(
            $user->enrollments()->with('course')->orderBy('id')->paginate($perPage)->withQueryString()
        );
    }
}
