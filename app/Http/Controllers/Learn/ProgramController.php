<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(setting('show_programs'), 404);

        return view('learn.programs.index', [
            'programs' => Program::published()->withCount('courses', 'members')->latest()->paginate(12),
        ]);
    }

    public function show(Request $request, Program $program)
    {
        $this->authorize('view', $program);
        $user = $request->user();
        $program->load('courses.instructors');

        $progress = $user ? $user->enrollments()->whereIn('course_id', $program->courses->pluck('id'))->get()->keyBy('course_id') : collect();

        // With enforce_course_order, a course unlocks once the previous one is completed.
        $unlocked = [];
        $previousDone = true;
        foreach ($program->courses as $course) {
            $unlocked[$course->id] = ! $program->enforce_course_order || $previousDone;
            $previousDone = $previousDone && (bool) $progress->get($course->id)?->completed_at;
        }

        return view('learn.programs.show', [
            'program' => $program,
            'isMember' => $program->hasMember($user),
            'progress' => $progress,
            'unlocked' => $unlocked,
        ]);
    }

    public function join(Request $request, Program $program, EnrollmentService $enrollments)
    {
        abort_unless($program->published, 404);
        $enrollments->joinProgram($request->user(), $program);

        return back()->with('success', __('You have joined the program.'));
    }
}
