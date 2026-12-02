<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\BatchFeedback;
use App\Models\Category;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class BatchController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(setting('show_batches'), 404);
        $user = $request->user();
        $tab = $request->query('tab', 'upcoming');

        $query = Batch::query()->withCount('enrollments', 'courses');
        match ($tab) {
            'enrolled' => $user ? $query->whereHas('enrollments', fn ($q) => $q->where('user_id', $user->id)) : $query->whereRaw('1 = 0'),
            'archived' => $query->published()->where('end_date', '<', today()),
            default => $query->published()->where('end_date', '>=', today()),
        };
        if ($category = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        return view('learn.batches.index', [
            'batches' => $query->orderBy('start_date')->paginate(12)->withQueryString(),
            'tab' => $tab,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Batch $batch)
    {
        $this->authorize('view', $batch);
        $user = $request->user();
        $isMember = $user?->can('participate', $batch) ?? false;

        $batch->load(['courses.instructors', 'instructors', 'category']);

        $data = [
            'batch' => $batch,
            'isMember' => $isMember,
            'isStudent' => $batch->hasStudent($user),
            'canManage' => $user?->can('update', $batch) ?? false,
            'seatsLeft' => $batch->seatsLeft(),
            'tab' => $request->query('tab', 'overview'),
        ];

        if ($isMember) {
            $batch->load(['liveClasses.host', 'timetable.reference', 'assessments.assessable']);
            $data['progress'] = $user->enrollments()->whereIn('course_id', $batch->courses->pluck('id'))->pluck('progress', 'course_id');
            $data['myFeedback'] = BatchFeedback::where('batch_id', $batch->id)->where('user_id', $user->id)->first();
            $data['quizScores'] = $user->quizSubmissions()->selectRaw('quiz_id, max(percentage) as best')->groupBy('quiz_id')->pluck('best', 'quiz_id');
            $data['assignmentStatus'] = AssignmentSubmission::where('user_id', $user->id)->pluck('status', 'assignment_id');
        }

        return view('learn.batches.show', $data);
    }

    public function enroll(Request $request, Batch $batch, EnrollmentService $enrollments)
    {
        $enrollments->enrollInBatch($request->user(), $batch);

        return redirect()->route('batches.show', $batch)->with('success', __('You have joined the batch.'));
    }

    public function feedback(Request $request, Batch $batch)
    {
        abort_unless($batch->hasStudent($request->user()), 403);

        $data = $request->validate([
            'content_rating' => ['required', 'integer', 'between:1,5'],
            'instructor_rating' => ['required', 'integer', 'between:1,5'],
            'value_rating' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string', 'max:3000'],
        ]);

        BatchFeedback::updateOrCreate(['batch_id' => $batch->id, 'user_id' => $request->user()->id], $data);

        return back()->with('success', __('Thanks for your feedback!'));
    }
}
