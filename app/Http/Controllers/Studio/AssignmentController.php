<?php

namespace App\Http\Controllers\Studio;

use App\Enums\AssignmentType;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $assignments = Assignment::query()->with('course')->withCount('submissions')
            ->withCount(['submissions as pending_count' => fn ($q) => $q->where('status', 'not_graded')])
            ->when(! $user->isModerator() && ! $user->isEvaluator(), fn ($q) => $q->where(fn ($w) => $w->where('created_by', $user->id)
                ->orWhereIn('course_id', $user->instructedCourses()->select('courses.id'))))
            ->when($request->query('q'), fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->latest()->paginate(20)->withQueryString();

        return view('studio.assignments.index', compact('assignments'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Assignment::class);

        return view('studio.assignments.form', [
            'assignment' => new Assignment(['course_id' => $request->query('course_id'), 'type' => AssignmentType::Pdf, 'grade_assignment' => true]),
            'courses' => $this->courseOptions($request),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Assignment::class);
        Assignment::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('studio.assignments.index')->with('success', __('Assignment created.'));
    }

    public function edit(Request $request, Assignment $assignment)
    {
        $this->authorize('update', $assignment);

        return view('studio.assignments.form', ['assignment' => $assignment, 'courses' => $this->courseOptions($request)]);
    }

    public function update(Request $request, Assignment $assignment)
    {
        $this->authorize('update', $assignment);
        $assignment->update($this->validated($request));

        return back()->with('success', __('Assignment saved.'));
    }

    public function destroy(Assignment $assignment)
    {
        $this->authorize('delete', $assignment);
        $assignment->delete();

        return redirect()->route('studio.assignments.index')->with('success', __('Assignment deleted.'));
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'question' => ['required', 'string', 'max:50000'],
            'type' => ['required', Rule::enum(AssignmentType::class)],
            'course_id' => ['nullable', 'exists:courses,id'],
            'grade_assignment' => ['boolean'],
            'show_answer' => ['boolean'],
            'answer' => ['nullable', 'string', 'max:50000'],
            'schedule_start' => ['nullable', 'date'],
            'schedule_end' => ['nullable', 'date', 'after:schedule_start'],
            'due_at' => ['nullable', 'date'],
        ]);

        if (! empty($data['course_id']) && ! $request->user()->can('update', Course::find($data['course_id']))) {
            $data['course_id'] = null;
        }

        return $data;
    }

    protected function courseOptions(Request $request)
    {
        $user = $request->user();

        return ($user->isModerator() ? Course::query() : $user->instructedCourses())->orderBy('title')->pluck('title', 'courses.id');
    }
}
