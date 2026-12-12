<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LifecycleMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** "Create your password" page linked from the invitation email of an added user. */
class InvitationController extends Controller
{
    public function show(Request $request, User $user, string $hash)
    {
        if (! $this->valid($request, $user, $hash)) {
            return response()->view('auth.invitation-expired', [], 403);
        }

        return view('auth.invitation', ['user' => $user, 'action' => $request->fullUrl()]);
    }

    public function store(Request $request, User $user, string $hash)
    {
        if (! $this->valid($request, $user, $hash)) {
            return response()->view('auth.invitation-expired', [], 403);
        }

        $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

        $user->forceFill(['password' => Hash::make($request->string('password')), 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('Your password is set. Welcome!'));
    }

    /** Signed, not expired, and the password has not been set since the link was sent. */
    protected function valid(Request $request, User $user, string $hash): bool
    {
        return $request->hasValidSignature() && $user->is_active
            && hash_equals(LifecycleMailer::invitationHash($user), $hash);
    }
}
