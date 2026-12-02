<?php

namespace App\Http\Controllers\Studio;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\BatchRequest;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BatchController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $batches = Batch::query()->withCount('enrollments', 'courses')
            ->when(! $user->isModerator(), fn ($q) => $q->whereHas('instructors', fn ($i) => $i->whereKey($user->id)))
            ->when($request->query('q'), fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->orderByDesc('start_date')->paginate(20)->withQueryString();

        return view('studio.batches.index', compact('batches'));
    }

    public function create()
    {
        $this->authorize('create', Batch::class);

        return view('studio.batches.form', $this->formData(new Batch([
            'start_date' => today()->addWeek(), 'end_date' => today()->addWeeks(5), 'timezone' => config('app.timezone'),
            'medium' => 'online', 'allow_self_enrollment' => true, 'show_live_class' => true,
        ])));
    }

    public function store(BatchRequest $request)
    {
        $this->authorize('create', Batch::class);

        $batch = new Batch($request->safe()->except(['image', 'instructors']));
        $batch->created_by = $request->user()->id;
        if ($request->hasFile('image')) {
            $batch->image = $request->file('image')->store('batches', 'public');
        }
        $batch->save();

        $instructors = collect($request->input('instructors', []))->push($request->user()->id)->unique();
        $batch->instructors()->sync($this->validInstructors($instructors));

        return redirect()->route('studio.batches.show', $batch)->with('success', __('Batch created. Add courses and students next.'));
    }

    public function show(Batch $batch)
    {
        $this->authorize('update', $batch);
        $batch->load('courses', 'instructors')->loadCount('enrollments', 'liveClasses', 'assessments');

        $courseIds = $batch->courses->pluck('id');
        $studentIds = $batch->enrollments()->pluck('user_id');

        $progress = Enrollment::query()
            ->whereIn('course_id', $courseIds)->whereIn('user_id', $studentIds)
            ->get()->groupBy('course_id')
            ->map(fn ($rows) => ['average' => round((float) $rows->avg('progress')), 'completed' => $rows->whereNotNull('completed_at')->count()]);

        $feedback = $batch->feedback()->get();

        return view('studio.batches.show', [
            'batch' => $batch,
            // Only courses this user may manage can be added: adding a course enrolls the batch's learners in it.
            'availableCourses' => Course::whereNotIn('id', $courseIds)
                ->when(! request()->user()->isModerator(), fn ($q) => $q->whereHas('instructors', fn ($i) => $i->whereKey(request()->user()->id)))
                ->orderBy('title')->pluck('title', 'id'),
            'progress' => $progress,
            'feedback' => [
                'count' => $feedback->count(),
                'content' => round((float) $feedback->avg('content_rating'), 1),
                'instructor' => round((float) $feedback->avg('instructor_rating'), 1),
                'value' => round((float) $feedback->avg('value_rating'), 1),
                'latest' => $feedback->sortByDesc('created_at')->take(5)->load('user'),
            ],
        ]);
    }

    public function edit(Batch $batch)
    {
        $this->authorize('update', $batch);

        return view('studio.batches.form', $this->formData($batch->load('instructors')));
    }

    public function update(BatchRequest $request, Batch $batch)
    {
        $this->authorize('update', $batch);

        $data = $request->safe()->except(['image', 'instructors']);
        if ($request->hasFile('image')) {
            if ($batch->image) {
                Storage::disk('public')->delete($batch->image);
            }
            $data['image'] = $request->file('image')->store('batches', 'public');
        }
        $batch->update($data);

        $instructors = collect($request->input('instructors', []));
        if ($instructors->isNotEmpty()) {
            $batch->instructors()->sync($this->validInstructors($instructors));
        }

        return back()->with('success', __('Batch saved.'));
    }

    public function destroy(Batch $batch)
    {
        $this->authorize('delete', $batch);
        $batch->delete();

        return redirect()->route('studio.batches.index')->with('success', __('Batch deleted.'));
    }

    public function attachCourse(Request $request, Batch $batch, EnrollmentService $enrollments)
    {
        $this->authorize('update', $batch);
        $data = $request->validate(['course_id' => ['required', 'exists:courses,id']]);

        $course = Course::findOrFail($data['course_id']);
        // Adding a course enrolls every learner of the batch in it, so it must be one this user manages.
        $this->authorize('update', $course);
        $batch->courses()->syncWithoutDetaching([$course->id => ['position' => $batch->courses()->count()]]);
        $enrollments->syncBatchCourse($batch, $course);

        return back()->with('success', __('Course added to batch.'));
    }

    public function detachCourse(Batch $batch, Course $course)
    {
        $this->authorize('update', $batch);
        $batch->courses()->detach($course->id);

        return back()->with('success', __('Course removed from batch.'));
    }

    protected function formData(Batch $batch): array
    {
        return [
            'batch' => $batch,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'instructors' => User::role([Role::Instructor->value, Role::Moderator->value, Role::Admin->value, Role::Evaluator->value])->orderBy('name')->get(['id', 'name']),
        ];
    }

    protected function validInstructors($ids): array
    {
        return User::whereIn('id', $ids)->role([Role::Instructor->value, Role::Moderator->value, Role::Admin->value, Role::Evaluator->value])->pluck('id')->all();
    }
}
