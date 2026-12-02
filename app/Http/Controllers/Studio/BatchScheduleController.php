<?php

namespace App\Http\Controllers\Studio;

use App\Enums\LiveClassProvider;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\BatchAssessment;
use App\Models\BatchTimetable;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\Quiz;
use App\Notifications\LmsNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class BatchScheduleController extends Controller
{
    public function index(Batch $batch)
    {
        $this->authorize('update', $batch);
        $batch->load('liveClasses.host', 'timetable.reference', 'assessments.assessable', 'courses', 'instructors');

        $courseIds = $batch->courses->pluck('id');

        return view('studio.batches.schedule', [
            'batch' => $batch,
            'lessons' => Lesson::whereIn('course_id', $courseIds)->with('course')->orderBy('course_id')->orderBy('position')->get()
                ->mapWithKeys(fn ($l) => [$l->id => $l->course->title.' › '.$l->title]),
            'quizzes' => $this->assessable(Quiz::query(), $courseIds)->orderBy('title')->pluck('title', 'id'),
            'assignments' => $this->assessable(Assignment::query(), $courseIds)->orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function storeLiveClass(Request $request, Batch $batch)
    {
        $this->authorize('update', $batch);
        $data = $this->validateLiveClass($request);

        $class = $batch->liveClasses()->create($data + ['host_id' => $request->user()->id, 'timezone' => $batch->timezone]);

        Notification::send($batch->students, new LmsNotification(
            'New live class ":title" on :date',
            ['title' => $class->title, 'date' => $class->starts_at->format('d.m.Y H:i')],
            route('batches.show', ['batch' => $batch, 'tab' => 'live']),
            'ri-vidicon-line',
        ));

        return back()->with('success', __('Live class scheduled.'));
    }

    public function updateLiveClass(Request $request, LiveClass $liveClass)
    {
        $this->authorize('update', $liveClass->batch);
        $liveClass->update($this->validateLiveClass($request) + $request->validate(['recording_url' => ['nullable', 'url', 'max:1000']]));

        return back()->with('success', __('Live class saved.'));
    }

    public function destroyLiveClass(LiveClass $liveClass)
    {
        $this->authorize('update', $liveClass->batch);
        $liveClass->delete();

        return back()->with('success', __('Live class deleted.'));
    }

    public function storeTimetable(Request $request, Batch $batch)
    {
        $this->authorize('update', $batch);
        $data = $request->validate([
            'reference_type' => ['nullable', Rule::in(['lesson', 'quiz', 'assignment'])],
            'reference_id' => ['nullable', 'required_with:reference_type', 'integer'],
            'title' => ['nullable', 'required_without:reference_type', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'milestone' => ['boolean'],
        ]);
        if (empty($data['reference_type'])) {
            $data['reference_type'] = $data['reference_id'] = null;
        }

        $batch->timetable()->create($data);

        return back()->with('success', __('Schedule entry added.'));
    }

    public function destroyTimetable(BatchTimetable $entry)
    {
        $this->authorize('update', $entry->batch);
        $entry->delete();

        return back()->with('success', __('Schedule entry removed.'));
    }

    public function storeAssessment(Request $request, Batch $batch)
    {
        $this->authorize('update', $batch);
        $data = $request->validate([
            'assessable_type' => ['required', Rule::in(['quiz', 'assignment'])],
            'assessable_id' => ['required', 'integer'],
        ]);
        $item = ($data['assessable_type'] === 'quiz' ? Quiz::query() : Assignment::query())->find($data['assessable_id']);
        abort_unless($item, 422);
        // Learners of the batch can take the assessment, so it must belong to one of the batch's courses
        // or be one this user may edit.
        abort_unless(($item->course_id && $batch->courses()->whereKey($item->course_id)->exists()) || $item->isEditableBy($request->user()), 403);

        BatchAssessment::firstOrCreate(['batch_id' => $batch->id] + $data);

        return back()->with('success', __('Assessment added.'));
    }

    public function destroyAssessment(BatchAssessment $assessment)
    {
        $this->authorize('update', $assessment->batch);
        $assessment->delete();

        return back()->with('success', __('Assessment removed.'));
    }

    protected function validateLiveClass(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'provider' => ['required', Rule::enum(LiveClassProvider::class)],
            'join_url' => ['nullable', 'url', 'max:1000'],
            'start_url' => ['nullable', 'url', 'max:1000'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'min:5', 'max:600'],
        ]);
        $data['starts_at'] = Carbon::parse($data['date'].' '.$data['time']);
        unset($data['date'], $data['time']);

        return $data;
    }

    /** Quizzes or assignments of the batch's courses, plus unattached ones this user created (all for moderators). */
    protected function assessable($query, $courseIds)
    {
        $user = request()->user();

        return $query->where(fn ($q) => $q->whereIn('course_id', $courseIds)
            ->orWhere(fn ($q) => $q->whereNull('course_id')->when(! $user->isModerator(), fn ($q) => $q->where('created_by', $user->id))));
    }
}
