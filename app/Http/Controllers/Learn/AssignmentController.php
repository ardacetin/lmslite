<?php

namespace App\Http\Controllers\Learn;

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentType;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\BatchAssessment;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LmsNotification;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    public static function canSubmit(User $user, Assignment $assignment): bool
    {
        if ($user->isModerator() || $assignment->isEditableBy($user)) {
            return true;
        }
        $inBatch = fn () => BatchAssessment::query()
            ->where('assessable_type', 'assignment')->where('assessable_id', $assignment->id)
            ->whereIn('batch_id', $user->batchEnrollments()->select('batch_id'))
            ->exists();

        // Inside a lesson, the assignment opens when the lesson is released (drip release).
        $lessons = Lesson::where('assignment_id', $assignment->id)->whereIn('course_id', $user->enrollments()->select('course_id'))->get();
        if ($lessons->isNotEmpty()) {
            return app(ProgressService::class)->anyReleased($user, $lessons) || $inBatch();
        }
        if ($assignment->course_id && $user->enrollments()->where('course_id', $assignment->course_id)->exists()) {
            return true;
        }

        return $inBatch();
    }

    public function show(Request $request, Assignment $assignment)
    {
        abort_unless(self::canSubmit($request->user(), $assignment), 403);

        return view('learn.assignments.show', [
            'assignment' => $assignment,
            'submission' => $assignment->submissions()->where('user_id', $request->user()->id)->first(),
        ]);
    }

    public function submit(Request $request, Assignment $assignment, ProgressService $progress)
    {
        $user = $request->user();
        abort_unless(self::canSubmit($user, $assignment), 403);

        if (! $assignment->isOpen()) {
            return back()->with('error', __('This assignment is not accepting submissions.'));
        }

        $existing = $assignment->submissions()->where('user_id', $user->id)->first();
        if ($existing && in_array($existing->status, [AssignmentStatus::Pass, AssignmentStatus::Fail], true)) {
            return back()->with('error', __('This assignment has already been graded.'));
        }

        $rules = match ($assignment->type) {
            AssignmentType::Url => ['url' => ['required', 'url', 'max:1000']],
            AssignmentType::Text => ['answer' => ['required', 'string', 'max:50000']],
            default => ['file' => [$existing?->attachment_path ? 'nullable' : 'required', 'file', 'max:20480', 'mimes:'.implode(',', $assignment->acceptedExtensions())]],
        };
        $rules['lesson_id'] = ['nullable', 'integer', 'exists:lessons,id'];
        $data = $request->validate($rules);

        $payload = [
            'lesson_id' => $data['lesson_id'] ?? $existing?->lesson_id,
            'status' => $assignment->grade_assignment ? AssignmentStatus::NotGraded : AssignmentStatus::NotApplicable,
            'answer' => $data['answer'] ?? null,
            'url' => $data['url'] ?? null,
            'submitted_at' => now(),
        ];

        if ($request->hasFile('file')) {
            if ($existing?->attachment_path) {
                Storage::disk('local')->delete($existing->attachment_path);
            }
            $file = $request->file('file');
            $payload['attachment_path'] = $file->store("assignments/{$assignment->id}", 'local');
            $payload['attachment_name'] = $file->getClientOriginalName();
        }

        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'user_id' => $user->id],
            $payload,
        );

        if ($submission->lesson_id && ($lesson = Lesson::find($submission->lesson_id)) && $lesson->assignment_id === $assignment->id) {
            $progress->markComplete($user, $lesson);
        }

        if ($assignment->grade_assignment) {
            $recipients = $assignment->course?->instructors ?? collect();
            if ($recipients->isEmpty() && $assignment->creator) {
                $recipients = collect([$assignment->creator]);
            }
            foreach ($recipients as $recipient) {
                $recipient->notify(new LmsNotification(
                    ':name submitted ":assignment"',
                    ['name' => $user->name, 'assignment' => $assignment->title],
                    route('studio.assignment-submissions.show', $submission),
                    'ri-draft-line',
                ));
            }
        }

        return back()->with('success', __('Your submission has been saved.'));
    }

    public function file(Request $request, AssignmentSubmission $submission)
    {
        $user = $request->user();
        abort_unless($submission->user_id === $user->id || $user->can('grade', $submission->assignment), 403);
        abort_unless($submission->attachment_path && Storage::disk('local')->exists($submission->attachment_path), 404);

        return Storage::disk('local')->download($submission->attachment_path, $submission->attachment_name);
    }
}
