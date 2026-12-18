<?php

namespace App\Enums;

enum EmailTemplateKey: string
{
    use EnumHelpers;

    case Welcome = 'welcome';
    case Invitation = 'invitation';
    case VerifyEmail = 'verify_email';
    case EnrollNudge = 'enroll_nudge';
    case CourseReminder = 'course_reminder';
    case CourseCompleted = 'course_completed';
    case CourseAnnouncement = 'course_announcement';
    case WeeklySummary = 'weekly_summary';

    public function label(): string
    {
        return match ($this) {
            self::Welcome => __('Welcome email'),
            self::Invitation => __('Welcome email for added users'),
            self::VerifyEmail => __('Email verification'),
            self::EnrollNudge => __('Course enrollment nudge'),
            self::CourseReminder => __('Unfinished course reminder'),
            self::CourseCompleted => __('Congratulations on completion'),
            self::CourseAnnouncement => __('Course announcement'),
            self::WeeklySummary => __('Weekly summary for instructors'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Welcome => 'blue',
            self::Invitation => 'cyan',
            self::VerifyEmail => 'gray',
            self::EnrollNudge => 'purple',
            self::CourseReminder => 'orange',
            self::CourseCompleted => 'green',
            self::CourseAnnouncement => 'yellow',
            self::WeeklySummary => 'yellow',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Welcome => __('Sent right after a learner signs up (after they confirm their email when verification is on).'),
            self::Invitation => __('Sent to users added by an administrator (for example with bulk import) when you choose to notify them. It contains the button to create their password.'),
            self::VerifyEmail => __('Sent on sign up and on request when email verification is on. It cannot be turned off.'),
            self::EnrollNudge => __('Sent when a learner has not enrolled in any course a few days after signing up.'),
            self::CourseReminder => __('Sent when a learner has not made progress in a started course for a while.'),
            self::CourseCompleted => __('Sent when a learner completes a course.'),
            self::CourseAnnouncement => __('Sent to the learners of a course when the course team posts an announcement and chooses to email it.'),
            self::WeeklySummary => __('Sent every Monday morning to instructors of published courses, with the last 7 days of each course.'),
        };
    }

    /** Marketing-style emails, announcements and digests honour the recipient's unsubscribe choice. */
    public function respectsOptOut(): bool
    {
        return in_array($this, [self::EnrollNudge, self::CourseReminder, self::CourseAnnouncement, self::WeeklySummary], true);
    }

    /** Account emails that must always go out; they have no on/off switch. */
    public function isRequired(): bool
    {
        return in_array($this, [self::VerifyEmail, self::Invitation], true);
    }

    /** Emails sent a set number of days after an event (the delay is editable). */
    public function isScheduled(): bool
    {
        return in_array($this, [self::EnrollNudge, self::CourseReminder], true);
    }

    /** @return array<string, string> placeholder => description */
    public function placeholders(): array
    {
        $base = ['name' => __('Learner name'), 'site_name' => __('Site name'), 'courses_url' => __('Course catalogue link'), 'dashboard_url' => __('Dashboard link')];

        return match ($this) {
            self::Welcome => $base,
            self::Invitation => $base + ['email' => __('Email address (used to log in)'), 'set_password_url' => __('Create password link (valid for 7 days)')],
            self::VerifyEmail => $base + ['verification_url' => __('Verification link (valid for 24 hours)')],
            self::EnrollNudge => $base + ['popular_courses' => __('List of popular courses')],
            self::CourseReminder => $base + ['course' => __('Course title'), 'course_url' => __('Continue link'), 'progress' => __('Progress (%)')],
            self::CourseCompleted => $base + ['course' => __('Course title'), 'course_url' => __('Course link'), 'certificate_url' => __('Certificate link (empty if none)')],
            self::CourseAnnouncement => $base + ['course' => __('Course title'), 'announcement_title' => __('Announcement title'), 'announcement' => __('Announcement text'), 'announcement_url' => __('Announcement link')],
            self::WeeklySummary => ['name' => __('Instructor name')] + $base + ['period' => __('Dates covered'), 'summary' => __('Summary of each course'), 'reports_url' => __('Link to your courses')],
        };
    }
}
