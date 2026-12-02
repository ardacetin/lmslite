<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class CourseStudentController extends Controller
{
    public function index(Request $request, Course $course)
    {
        $this->authorize('manageStudents', $course);

        $enrollments = $course->enrollments()->with('user', 'batch', 'currentLesson')
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->latest()->paginate(25)->withQueryString();

        $all = $course->enrollments();

        return view('studio.courses.students', [
            'course' => $course,
            'enrollments' => $enrollments,
            'stats' => [
                'total' => (clone $all)->count(),
                'completed' => (clone $all)->whereNotNull('completed_at')->count(),
                'average' => round((float) (clone $all)->avg('progress')),
            ],
        ]);
    }

    public function store(Request $request, Course $course, EnrollmentService $enrollments)
    {
        $this->authorize('manageStudents', $course);
        $data = $request->validate(['email' => ['required', 'email', 'exists:users,email']], ['email.exists' => __('No user with this email address.')]);

        $enrollments->enroll(User::where('email', $data['email'])->firstOrFail(), $course);

        return back()->with('success', __('Student enrolled.'));
    }

    public function destroy(Course $course, User $user, EnrollmentService $enrollments)
    {
        $this->authorize('manageStudents', $course);
        $enrollments->unenroll($user, $course);

        return back()->with('success', __('Student removed.'));
    }
}
