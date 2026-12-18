<?php

namespace App\Listeners;

use App\Enums\AssignmentStatus;
use App\Enums\BadgeTrigger;
use App\Events\AssignmentGraded;
use App\Events\CertificateIssued;
use App\Events\CourseCompleted;
use App\Events\LessonCompleted;
use App\Events\QuizSubmitted;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\QuizSubmission;
use App\Services\BadgeService;
use App\Services\CertificateService;
use App\Services\LifecycleMailer;
use App\Services\PointsService;
use App\Services\ProgressService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Events\Dispatcher;

class LmsEventSubscriber
{
    public function __construct(
        protected BadgeService $badges,
        protected CertificateService $certificates,
        protected ProgressService $progress,
        protected PointsService $points,
    ) {}

    public function onLessonCompleted(LessonCompleted $event): void
    {
        $this->points->lessonCompleted($event->user, $event->lesson);

        $count = LessonProgress::query()->where('user_id', $event->user->id)->count();
        $this->badges->handle(BadgeTrigger::LessonsCompleted, $event->user, $event->lesson, $count);
    }

    public function onRegistered(Registered $event): void
    {
        // With verification on, the welcome email waits until the address is confirmed
        // (Laravel sends the verification email for Registered on its own).
        if (! $event->user->hasVerifiedEmail()) {
            return;
        }
        $user = $event->user;
        defer(fn () => app(LifecycleMailer::class)->welcome($user));
    }

    public function onVerified(Verified $event): void
    {
        $user = $event->user;
        defer(fn () => app(LifecycleMailer::class)->welcome($user));
    }

    public function onCourseCompleted(CourseCompleted $event): void
    {
        $enrollment = $event->enrollment->loadMissing('course', 'user');
        $this->points->courseCompleted($enrollment);
        $this->certificates->issueOnCompletion($enrollment);
        defer(fn () => app(LifecycleMailer::class)->courseCompleted($enrollment->fresh()));

        $count = Enrollment::query()->where('user_id', $enrollment->user_id)->whereNotNull('completed_at')->count();
        $this->badges->handle(BadgeTrigger::CourseCompleted, $enrollment->user, $enrollment->course, $count);
    }

    public function onQuizSubmitted(QuizSubmitted $event): void
    {
        $submission = $event->submission->loadMissing('quiz.lessons', 'user');

        // Attempting the quiz completes any lesson it is embedded in.
        foreach ($submission->quiz->lessons as $lesson) {
            $this->progress->markComplete($submission->user, $lesson);
        }

        $this->points->quizSubmitted($submission);

        if ($submission->passed) {
            $count = QuizSubmission::query()->where('user_id', $submission->user_id)->where('passed', true)->distinct()->count('quiz_id');
            $this->badges->handle(BadgeTrigger::QuizPassed, $submission->user, $submission->quiz, $count);
        }
    }

    public function onAssignmentGraded(AssignmentGraded $event): void
    {
        $submission = $event->submission->loadMissing('user', 'assignment');
        $this->points->assignmentGraded($submission);
        if ($submission->status === AssignmentStatus::Pass) {
            $this->badges->handle(BadgeTrigger::AssignmentPassed, $submission->user, $submission->assignment);
        }
    }

    public function onCertificateIssued(CertificateIssued $event): void
    {
        $certificate = $event->certificate->loadMissing('user');
        $count = Certificate::query()->where('user_id', $certificate->user_id)->count();
        $this->badges->handle(BadgeTrigger::CertificateIssued, $certificate->user, $certificate, $count);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Registered::class => 'onRegistered',
            Verified::class => 'onVerified',
            LessonCompleted::class => 'onLessonCompleted',
            CourseCompleted::class => 'onCourseCompleted',
            QuizSubmitted::class => 'onQuizSubmitted',
            AssignmentGraded::class => 'onAssignmentGraded',
            CertificateIssued::class => 'onCertificateIssued',
        ];
    }
}
