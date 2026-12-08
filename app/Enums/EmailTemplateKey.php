<?php

namespace App\Enums;

enum EmailTemplateKey: string
{
    use EnumHelpers;

    case Welcome = 'welcome';
    case VerifyEmail = 'verify_email';
    case EnrollNudge = 'enroll_nudge';
    case CourseReminder = 'course_reminder';
    case CourseCompleted = 'course_completed';

    public function label(): string
    {
        return match ($this) {
            self::Welcome => __('Welcome email'),
            self::VerifyEmail => __('Email verification'),
            self::EnrollNudge => __('Course enrollment nudge'),
            self::CourseReminder => __('Unfinished course reminder'),
            self::CourseCompleted => __('Congratulations on completion'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Welcome => 'blue',
            self::VerifyEmail => 'gray',
            self::EnrollNudge => 'purple',
            self::CourseReminder => 'orange',
            self::CourseCompleted => 'green',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Welcome => __('Sent right after a learner signs up (after they confirm their email when verification is on).'),
            self::VerifyEmail => __('Sent on sign up and on request when email verification is on. It cannot be turned off.'),
            self::EnrollNudge => __('Sent when a learner has not enrolled in any course a few days after signing up.'),
            self::CourseReminder => __('Sent when a learner has not made progress in a started course for a while.'),
            self::CourseCompleted => __('Sent when a learner completes a course.'),
        };
    }

    /** Marketing-style emails honour the learner's unsubscribe choice. */
    public function respectsOptOut(): bool
    {
        return in_array($this, [self::EnrollNudge, self::CourseReminder], true);
    }

    /** Account emails that must always go out; they have no on/off switch. */
    public function isRequired(): bool
    {
        return $this === self::VerifyEmail;
    }

    public function isScheduled(): bool
    {
        return $this->respectsOptOut();
    }

    /** @return array<string, string> placeholder => description */
    public function placeholders(): array
    {
        $base = ['name' => __('Learner name'), 'site_name' => __('Site name'), 'courses_url' => __('Course catalogue link'), 'dashboard_url' => __('Dashboard link')];

        return match ($this) {
            self::Welcome => $base,
            self::VerifyEmail => $base + ['verification_url' => __('Verification link (valid for 24 hours)')],
            self::EnrollNudge => $base + ['popular_courses' => __('List of popular courses')],
            self::CourseReminder => $base + ['course' => __('Course title'), 'course_url' => __('Continue link'), 'progress' => __('Progress (%)')],
            self::CourseCompleted => $base + ['course' => __('Course title'), 'course_url' => __('Course link'), 'certificate_url' => __('Certificate link (empty if none)')],
        };
    }
}
