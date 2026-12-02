<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class EmailPreferenceController extends Controller
{
    /** Signed link from reminder emails: one click unsubscribes, a button re-subscribes. */
    public function unsubscribe(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        if ($request->isMethod('post')) {
            $user->update(['email_opt_out' => ! $request->boolean('resubscribe')]);
        } else {
            $user->update(['email_opt_out' => true]);
        }

        return view('learn.emails.unsubscribed', ['user' => $user->fresh()]);
    }
}
