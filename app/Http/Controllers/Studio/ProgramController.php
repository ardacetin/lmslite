<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Program;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProgramController extends Controller
{
    public function index()
    {
        return view('studio.programs.index', [
            'programs' => Program::withCount('courses', 'members')->latest()->paginate(20),
        ]);
    }

    public function create()
    {
        return view('studio.programs.form', ['program' => new Program, 'availableCourses' => collect()]);
    }

    public function store(Request $request)
    {
        $program = Program::create($this->payload($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('studio.programs.edit', $program)->with('success', __('Program created. Add courses next.'));
    }

    public function edit(Program $program)
    {
        $program->load('courses', 'members');

        return view('studio.programs.form', [
            'program' => $program,
            'availableCourses' => Course::whereNotIn('id', $program->courses->pluck('id'))->orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function update(Request $request, Program $program)
    {
        $program->update($this->payload($request, $program));

        return back()->with('success', __('Program saved.'));
    }

    public function destroy(Program $program)
    {
        $this->deleteImage($program);
        $program->delete();

        return redirect()->route('studio.programs.index')->with('success', __('Program deleted.'));
    }

    public function attachCourse(Request $request, Program $program)
    {
        $data = $request->validate(['course_id' => ['required', 'exists:courses,id']]);
        $program->courses()->syncWithoutDetaching([$data['course_id'] => ['position' => $program->courses()->count()]]);

        return back()->with('success', __('Course added.'));
    }

    public function detachCourse(Program $program, Course $course)
    {
        $program->courses()->detach($course->id);

        return back()->with('success', __('Course removed.'));
    }

    public function reorder(Request $request, Program $program)
    {
        $data = $request->validate(['courses' => ['required', 'array'], 'courses.*' => ['integer']]);
        foreach ($data['courses'] as $position => $courseId) {
            $program->courses()->updateExistingPivot($courseId, ['position' => $position]);
        }

        return response()->json(['ok' => true, 'message' => __('Order saved.')]);
    }

    public function addMember(Request $request, Program $program, EnrollmentService $enrollments)
    {
        $data = $request->validate(['email' => ['required', 'email', 'exists:users,email']], ['email.exists' => __('No user with this email address.')]);
        $enrollments->joinProgram(User::where('email', $data['email'])->firstOrFail(), $program);

        return back()->with('success', __('Member added.'));
    }

    public function removeMember(Program $program, User $user)
    {
        $program->members()->detach($user->id);

        return back()->with('success', __('Member removed.'));
    }

    protected function payload(Request $request, ?Program $program = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'published' => ['boolean'],
            'enforce_course_order' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ]);
        unset($data['image'], $data['remove_image']);

        if ($program && $request->boolean('remove_image')) {
            $this->deleteImage($program);
            $data['image'] = null;
        }
        if ($request->hasFile('image')) {
            if ($program) {
                $this->deleteImage($program);
            }
            $data['image'] = $request->file('image')->store('programs', 'public');
        }

        return $data;
    }

    /** Remove an uploaded featured image (external URLs are left alone). */
    protected function deleteImage(Program $program): void
    {
        if ($program->image && ! str_starts_with($program->image, 'http')) {
            Storage::disk('public')->delete($program->image);
        }
    }
}
