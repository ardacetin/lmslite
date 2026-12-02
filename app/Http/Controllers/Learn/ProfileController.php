<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\User;

class ProfileController extends Controller
{
    public function show(User $user)
    {
        abort_unless($user->is_active, 404);

        return view('learn.profile.show', [
            'user' => $user,
            'enrolled' => $user->enrolledCourses()->published()->with('instructors')->latest('enrollments.created_at')->take(12)->get(),
            'teaching' => $user->instructedCourses()->published()->with('instructors')->get(),
            'certificates' => $user->certificates()->where('published', true)->with('course', 'batch')->latest('issue_date')->get(),
            'badges' => $user->badgeAssignments()->with('badge')->latest('issued_at')->get(),
        ]);
    }
}
