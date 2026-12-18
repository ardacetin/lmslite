<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\NewsletterService;
use App\Support\SignupFields;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function locale(Request $request)
    {
        $data = $request->validate(['locale' => ['required', Rule::in(SetLocale::SUPPORTED)]]);
        $request->session()->put('locale', $data['locale']);
        $request->user()?->update(['locale' => $data['locale']]);

        return back();
    }

    public function profile(Request $request)
    {
        return view('learn.settings.profile', [
            'user' => $request->user(),
            'signupFields' => SignupFields::active(),
            'signupAnswers' => SignupFields::answersFor($request->user()),
            'newsletterSubscribed' => (bool) app(NewsletterService::class)->forUser($request->user())?->isSubscribed(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'show_on_leaderboard' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('remove_avatar') && $user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $data['avatar'] = null;
        } elseif ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        } else {
            unset($data['avatar']);
        }
        unset($data['remove_avatar']);

        $emailChanged = $data['email'] !== $user->email;
        $user->update($data);
        $request->session()->put('locale', $user->locale);

        // A new address has to be confirmed again while verification is enforced.
        if ($emailChanged && User::verificationRequired() && ! $user->isAdmin()) {
            $user->forceFill(['email_verified_at' => null])->save();
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')->with('success', __('Profile updated. We sent a verification link to your new address.'));
        }

        return back()->with('success', __('Profile updated.'));
    }

    public function updateAnswers(Request $request)
    {
        $fields = SignupFields::active();
        $request->validate(SignupFields::rules($fields), [], SignupFields::attributes($fields));

        SignupFields::save($request->user(), (array) $request->input('extra', []), $fields);

        return back()->with('success', __('Your information has been saved.'));
    }
}
