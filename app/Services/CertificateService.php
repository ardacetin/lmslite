<?php

namespace App\Services;

use App\Events\CertificateIssued;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\LmsNotification;
use Barryvdh\DomPDF\Facade\Pdf;

class CertificateService
{
    public function issue(User $user, ?Course $course = null, ?Batch $batch = null, ?User $evaluator = null, ?User $issuer = null): Certificate
    {
        $existing = Certificate::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course?->id)
            ->where('batch_id', $batch?->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $certificate = Certificate::query()->create([
            'user_id' => $user->id,
            'course_id' => $course?->id,
            'batch_id' => $batch?->id,
            'evaluator_id' => $evaluator?->id,
            'issued_by' => $issuer?->id,
            'issue_date' => now()->toDateString(),
            'published' => true,
        ]);

        $user->notify(new LmsNotification(
            'Congratulations! You earned a certificate for :title',
            ['title' => $certificate->title()],
            route('certificates.show', $certificate),
            'ri-award-line',
        ));

        CertificateIssued::dispatch($certificate);

        return $certificate;
    }

    /** Called when a learner completes a course. */
    public function issueOnCompletion(Enrollment $enrollment): ?Certificate
    {
        $course = $enrollment->course;
        if (! $course->enable_certification || $course->evaluation_required) {
            return null;
        }

        return $this->issue($enrollment->user, $course);
    }

    /** @param  array<int>  $userIds */
    public function bulkIssueForBatch(Batch $batch, array $userIds, ?User $issuer = null): int
    {
        $count = 0;
        foreach ($batch->students()->whereIn('users.id', $userIds)->get() as $student) {
            $certificate = $this->issue($student, null, $batch, null, $issuer);
            $count += $certificate->wasRecentlyCreated ? 1 : 0;
        }

        return $count;
    }

    public function pdf(Certificate $certificate)
    {
        $certificate->loadMissing('user', 'course.instructors', 'batch', 'evaluator');

        return Pdf::loadView('certificates.pdf', ['certificate' => $certificate])
            ->setPaper('a4', 'landscape');
    }
}
