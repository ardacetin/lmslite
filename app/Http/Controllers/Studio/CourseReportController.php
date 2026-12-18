<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Notifications\LmsNotification;
use App\Services\CourseReport;
use App\Services\LifecycleMailer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class CourseReportController extends Controller
{
    /** Inactivity filters offered on the report (days). */
    public const INACTIVE_DAYS = [7, 14, 30];

    /** A learner gets at most one manual reminder per course in this many days. */
    public const REMINDER_DAYS = 3;

    public function show(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $days = self::days($request);
        $report = new CourseReport($course);
        $inactive = $report->inactive($days);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('studio.courses.reports', [
            'course' => $course,
            'days' => $days,
            'summary' => $report->summary(),
            'completionTime' => $report->completionTime(),
            'dropOff' => $report->dropOff(),
            'inactive' => new LengthAwarePaginator($inactive->forPage($page, 50), $inactive->count(), 50, $page, ['path' => $request->url(), 'query' => $request->query()]),
            'remindAfter' => now()->subDays(self::REMINDER_DAYS),
        ]);
    }

    /** In-app notification and reminder email to the selected inactive learners. */
    public function remind(Request $request, Course $course, LifecycleMailer $mailer)
    {
        $this->authorize('update', $course);
        $data = $request->validate([
            'enrollments' => ['required', 'array', 'max:100'],
            'enrollments.*' => ['integer'],
        ], ['enrollments.required' => __('Select at least one learner.')]);

        $sent = 0;
        $skipped = 0;
        $enrollments = $course->enrollments()->whereIn('id', $data['enrollments'])->whereNull('completed_at')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))->with('user')->get();
        foreach ($enrollments as $enrollment) {
            // Claim the slot atomically, so a double click cannot remind twice.
            $claimed = Enrollment::query()->whereKey($enrollment->id)
                ->where(fn ($q) => $q->whereNull('reminded_at')->orWhere('reminded_at', '<=', now()->subDays(self::REMINDER_DAYS)))
                ->toBase()->update(['reminded_at' => now()]);
            if (! $claimed) {
                $skipped++;

                continue;
            }

            $enrollment->user->notify(new LmsNotification(
                'Continue where you left off in :course',
                ['course' => $course->title],
                route('courses.learn', $course),
                'ri-alarm-line',
            ));
            $mailer->courseReminder($enrollment->setRelation('course', $course));
            $sent++;
        }

        $message = trans_choice(':count reminder sent.|:count reminders sent.', $sent);
        if ($skipped) {
            $message .= ' '.trans_choice(':count learner was skipped because they were reminded in the last :days days.|:count learners were skipped because they were reminded in the last :days days.', $skipped, ['days' => self::REMINDER_DAYS]);
        }

        return back()->with($sent ? 'success' : 'error', $message);
    }

    public static function days(Request $request): int
    {
        $days = (int) $request->query('days', 14);

        return in_array($days, self::INACTIVE_DAYS, true) ? $days : 14;
    }
}
