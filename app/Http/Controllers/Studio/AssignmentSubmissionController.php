<?php

namespace App\Http\Controllers\Studio;

use App\Enums\AssignmentStatus;
use App\Events\AssignmentGraded;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Notifications\LmsNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssignmentSubmissionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = AssignmentSubmission::query()->with('assignment', 'user', 'evaluator')
            ->when($request->query('assignment'), fn ($q, $id) => $q->where('assignment_id', $id))
            ->when($request->query('status', 'not_graded'), fn ($q, $s) => $s === 'all' ? $q : $q->where('status', $s));

        if (! $user->isModerator() && ! $user->isEvaluator()) {
            $query->whereHas('assignment', fn ($a) => $a->where('created_by', $user->id)
                ->orWhereIn('course_id', $user->instructedCourses()->select('courses.id')));
        }

        return view('studio.assignments.submissions', [
            'submissions' => $query->latest('updated_at')->paginate(25)->withQueryString(),
            'assignment' => $request->query('assignment') ? Assignment::find($request->query('assignment')) : null,
            'status' => $request->query('status', 'not_graded'),
        ]);
    }

    public function show(AssignmentSubmission $submission)
    {
        $this->authorize('grade', $submission->assignment);
        $submission->load('assignment', 'user', 'lesson.course', 'evaluator');

        return view('studio.assignments.grade', ['submission' => $submission]);
    }

    public function update(Request $request, AssignmentSubmission $submission)
    {
        $this->authorize('grade', $submission->assignment);
        abort_if($submission->user_id === $request->user()->id, 403, __('You cannot grade your own submission.'));

        $data = $request->validate([
            'status' => ['required', Rule::enum(AssignmentStatus::class)],
            'comments' => ['nullable', 'string', 'max:5000'],
        ]);

        $submission->update($data + ['evaluator_id' => $request->user()->id, 'graded_at' => now()]);

        AssignmentGraded::dispatch($submission);
        $submission->user->notify(new LmsNotification(
            'Your assignment ":assignment" has been graded',
            ['assignment' => $submission->assignment->title],
            route('assignments.show', $submission->assignment),
            'ri-draft-line',
        ));

        return redirect()->route('studio.assignment-submissions.index', ['assignment' => $submission->assignment_id])->with('success', __('Submission graded.'));
    }
}
