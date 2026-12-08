<?php

namespace App\Http\Controllers\Studio;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()->with('roles')->withCount('enrollments')
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($request->query('role'), fn ($q, $r) => $q->role($r))
            ->latest()->paginate(30)->withQueryString();

        return view('studio.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'roles' => ['nullable', 'array'],
            'roles.*' => [Rule::enum(Role::class)],
        ]);

        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
        // Accounts made by an admin do not need to verify their address.
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles(array_unique(array_merge([Role::Student->value], $data['roles'] ?? [])));

        return back()->with('success', __('User created.'));
    }

    public function edit(User $user)
    {
        return view('studio.users.edit', ['user' => $user->load('roles')->loadCount('enrollments', 'certificates')]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => [Rule::enum(Role::class)],
            'is_active' => ['boolean'],
            'email_verified' => ['boolean'],
        ]);

        $roles = $data['roles'] ?? [];
        // Never let an admin remove their own admin role or deactivate themselves.
        if ($user->is($request->user())) {
            $roles[] = Role::Admin->value;
            $data['is_active'] = true;
        }

        $user->syncRoles(array_unique($roles));
        $user->update(['is_active' => $data['is_active'] ?? $user->is_active]);
        if (array_key_exists('email_verified', $data) && $data['email_verified'] !== ($user->email_verified_at !== null)) {
            $user->forceFill(['email_verified_at' => $data['email_verified'] ? now() : null])->save();
        }

        return back()->with('success', __('User updated.'));
    }
}
