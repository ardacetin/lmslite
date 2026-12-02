<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class EmailPreferenceController extends Controller
{
    /**
     * Signed link from reminder emails. Opening it only asks for confirmation, because mail
     * scanners open links on their own; the change happens on POST (the button, or a mail
     * client's one-click unsubscribe, RFC 8058).
     */
    public function unsubscribe(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $changed = false;
        if ($request->isMethod('post')) {
            $user->update(['email_opt_out' => ! $request->boolean('resubscribe')]);
            $changed = true;
        }

        return view('learn.emails.unsubscribed', ['user' => $user->fresh(), 'changed' => $changed]);
    }
}
