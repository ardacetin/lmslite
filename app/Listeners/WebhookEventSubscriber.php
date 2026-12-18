<?php

namespace App\Listeners;

use App\Events\AssignmentGraded;
use App\Events\CertificateIssued;
use App\Events\CourseCompleted;
use App\Events\LessonCompleted;
use App\Events\QuizSubmitted;
use App\Http\Resources\Api\CertificateResource;
use App\Http\Resources\Api\CourseResource;
use App\Http\Resources\Api\EnrollmentResource;
use App\Http\Resources\Api\UserResource;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Events\Dispatcher;

/** Turns LMS events into outgoing webhook deliveries. The data uses the REST API's resources. */
class WebhookEventSubscriber
{
    public function __construct(protected WebhookDispatcher $webhooks) {}

    public function onUserCreated(User $user): void
    {
        $this->webhooks->dispatch('user.created', fn () => ($fresh = $user->fresh())
            ? ['user' => (new UserResource($fresh->load('roles')))->resolve()]
            : null);
    }

    public function onEnrollmentCreated(Enrollment $enrollment): void
    {
        $this->webhooks->dispatch('enrollment.created', fn () => ($fresh = $enrollment->fresh(['user', 'course']))
            ? ['enrollment' => (new EnrollmentResource($fresh))->resolve()]
            : null);
    }

    public function onLessonCompleted(LessonCompleted $event): void
    {
        $user = $event->user;
        $lesson = $event->lesson;
        $this->webhooks->dispatch('lesson.completed', fn () => [
            'user' => UserResource::summary($user),
            'course' => CourseResource::summary($lesson->course),
            'lesson' => ['id' => $lesson->id, 'title' => $lesson->title, 'slug' => $lesson->slug],
            'completed_at' => now()->toIso8601String(),
        ]);
    }

    public function onCourseCompleted(CourseCompleted $event): void
    {
        $enrollment = $event->enrollment;
        $this->webhooks->dispatch('course.completed', fn () => ($fresh = $enrollment->fresh(['user', 'course']))
            ? ['enrollment' => (new EnrollmentResource($fresh))->resolve()]
            : null);
    }

    public function onQuizSubmitted(QuizSubmitted $event): void
    {
        $submission = $event->submission;
        $this->webhooks->dispatch('quiz.submitted', function () use ($submission) {
            $submission->loadMissing('user', 'quiz');

            return [
                'user' => UserResource::summary($submission->user),
                'quiz' => ['id' => $submission->quiz->id, 'title' => $submission->quiz->title, 'course_id' => $submission->quiz->course_id],
                'submission' => [
                    'id' => $submission->id,
                    'status' => $submission->status?->value,
                    'score' => $submission->score,
                    'score_out_of' => $submission->score_out_of,
                    'percentage' => $submission->percentage,
                    'passed' => (bool) $submission->passed,
                    'submitted_at' => $submission->submitted_at?->toIso8601String(),
                ],
            ];
        });
    }

    public function onAssignmentGraded(AssignmentGraded $event): void
    {
        $submission = $event->submission;
        $this->webhooks->dispatch('assignment.graded', function () use ($submission) {
            $submission->loadMissing('user', 'assignment');

            return [
                'user' => UserResource::summary($submission->user),
                'assignment' => ['id' => $submission->assignment->id, 'title' => $submission->assignment->title, 'course_id' => $submission->assignment->course_id],
                'submission' => [
                    'id' => $submission->id,
                    'status' => $submission->status?->value,
                    'graded_at' => $submission->graded_at?->toIso8601String(),
                ],
            ];
        });
    }

    public function onCertificateIssued(CertificateIssued $event): void
    {
        $certificate = $event->certificate;
        $this->webhooks->dispatch('certificate.issued', fn () => [
            'certificate' => (new CertificateResource($certificate->loadMissing('user', 'course')))->resolve(),
        ]);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            'eloquent.created: '.User::class => 'onUserCreated',
            'eloquent.created: '.Enrollment::class => 'onEnrollmentCreated',
            LessonCompleted::class => 'onLessonCompleted',
            CourseCompleted::class => 'onCourseCompleted',
            QuizSubmitted::class => 'onQuizSubmitted',
            AssignmentGraded::class => 'onAssignmentGraded',
            CertificateIssued::class => 'onCertificateIssued',
        ];
    }
}
