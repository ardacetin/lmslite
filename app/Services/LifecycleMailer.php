<?php

namespace App\Services;

use App\Enums\EmailTemplateKey;
use App\Mail\TemplateMail;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\EmailDefaults;
use App\Support\MailSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class LifecycleMailer
{
    /** Cache key shared by the web trigger and the cron command so scheduled emails run once an hour. */
    public const HOURLY_LOCK = 'lms:lifecycle-emails';

    /** New accounts older than this are never nudged (avoids mailing old accounts at once). */
    public const NUDGE_WINDOW_DAYS = 14;

    public function welcome(User $user): bool
    {
        return $this->send(EmailTemplateKey::Welcome, $user);
    }

    /** Hours a verification link stays valid. */
    public const VERIFICATION_HOURS = 24;

    public function verifyEmail(User $user): bool
    {
        return $this->send(EmailTemplateKey::VerifyEmail, $user, ['verification_url' => $this->verificationUrl($user)], force: true);
    }

    /** Signed link built on the configured site address, never on the request's host headers. */
    public function verificationUrl(User $user): string
    {
        return $this->siteUrls()->temporarySignedRoute('verification.verify', now()->addHours(self::VERIFICATION_HOURS), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);
    }

    /** Days a "create your password" link from an invitation stays valid. */
    public const INVITATION_DAYS = 7;

    /** Welcome email for an account an administrator created, with the link to choose a password. */
    public function invitation(User $user): bool
    {
        return $this->send(EmailTemplateKey::Invitation, $user, [
            'email' => $this->escape($user->email),
            'set_password_url' => $this->invitationUrl($user),
        ], force: true);
    }

    /**
     * Signed link to choose a password. It carries a fingerprint of the current password hash,
     * so it stops working as soon as a password is set (one use only).
     */
    public function invitationUrl(User $user): string
    {
        return $this->siteUrls()->temporarySignedRoute('invitation.show', now()->addDays(self::INVITATION_DAYS), [
            'user' => $user->getRouteKey(),
            'hash' => self::invitationHash($user),
        ]);
    }

    public static function invitationHash(User $user): string
    {
        return substr(hash_hmac('sha256', (string) $user->getAuthPassword(), (string) config('app.key')), 0, 40);
    }

    /** URL generator rooted at the configured site address, never at the request's host headers. */
    protected function siteUrls(): UrlGenerator
    {
        $url = clone app('url');
        if ($root = setting('site_url')) {
            $url->forceRootUrl(rtrim($root, '/'));
            $url->forceScheme(parse_url($root, PHP_URL_SCHEME) ?: 'https');
        }

        return $url;
    }

    public function courseCompleted(Enrollment $enrollment): bool
    {
        $enrollment->loadMissing('user', 'course');
        // Once per enrollment: completing, un-completing and completing again does not resend it.
        if ($this->alreadySent(EmailTemplateKey::CourseCompleted, $enrollment)) {
            return false;
        }
        $certificate = Certificate::where('user_id', $enrollment->user_id)->where('course_id', $enrollment->course_id)->first();

        return $this->send(EmailTemplateKey::CourseCompleted, $enrollment->user, [
            'course' => $enrollment->course->title,
            'course_url' => route('courses.show', $enrollment->course),
            'certificate_url' => $certificate ? '['.__('View your certificate').']('.route('certificates.show', $certificate).')' : '',
        ], $enrollment);
    }

    /**
     * Email a new announcement to the course's learners, except those who unsubscribed and the author.
     * Returns the number of emails sent.
     */
    public function courseAnnouncement(CourseAnnouncement $announcement): int
    {
        if (! setting('mail_enabled') || ! $this->template(EmailTemplateKey::CourseAnnouncement)->enabled) {
            return 0;
        }
        $announcement->loadMissing('course');
        $vars = [
            'course' => $announcement->course->title,
            'announcement_title' => $this->escape($announcement->title),
            'announcement' => $this->plainText($announcement->body),
            'announcement_url' => $announcement->url(),
        ];
        $sent = 0;

        $announcement->course->students()
            ->where('users.is_active', true)->where('users.email_opt_out', false)
            ->when($announcement->user_id, fn ($q, $author) => $q->whereKeyNot($author))
            ->chunkById(100, function ($users) use ($announcement, $vars, &$sent) {
                foreach ($users as $user) {
                    $sent += (int) $this->send(EmailTemplateKey::CourseAnnouncement, $user, $vars, $announcement);
                }
            });

        return $sent;
    }

    /** Run the time-based emails. Returns the number of emails sent. */
    public function runScheduled(): int
    {
        // While sending is off, scheduled emails wait (they are not "used up" in the log).
        if (! setting('mail_enabled')) {
            return 0;
        }
        // Links always point at the configured site address, whatever request triggered the run.
        if ($url = setting('site_url')) {
            URL::forceRootUrl($url);
        }
        EmailDefaults::ensure();

        return $this->sendEnrollNudges() + $this->sendCourseReminders() + $this->sendWeeklySummaries();
    }

    public function sendEnrollNudges(): int
    {
        $template = $this->template(EmailTemplateKey::EnrollNudge);
        if (! $template->enabled) {
            return 0;
        }
        $days = max(1, $template->delay_days ?? 3);
        $sent = 0;

        User::query()
            ->where('is_active', true)->where('email_opt_out', false)
            ->whereBetween('created_at', [now()->subDays($days + self::NUDGE_WINDOW_DAYS), now()->subDays($days)])
            ->whereDoesntHave('enrollments')
            ->when(User::verificationRequired(), fn ($q) => $q->whereNotNull('email_verified_at'))
            ->whereNotIn('id', EmailLog::query()->where('template', EmailTemplateKey::EnrollNudge->value)->where('status', 'sent')->whereNotNull('user_id')->select('user_id'))
            ->role('student')
            ->chunkById(100, function ($users) use (&$sent) {
                $popular = $this->popularCourses();
                foreach ($users as $user) {
                    $sent += (int) $this->send(EmailTemplateKey::EnrollNudge, $user, ['popular_courses' => $popular]);
                }
            });

        return $sent;
    }

    public function sendCourseReminders(): int
    {
        $template = $this->template(EmailTemplateKey::CourseReminder);
        if (! $template->enabled) {
            return 0;
        }
        $days = max(1, $template->delay_days ?? 7);
        $max = max(1, $template->max_sends ?? 2);
        $cutoff = now()->subDays($days);
        $sent = 0;

        Enrollment::query()
            ->whereNull('completed_at')->where('progress', '<', 100)
            ->where('created_at', '<=', $cutoff)
            ->whereHas('course', fn ($q) => $q->published())
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('email_opt_out', false))
            ->with('user', 'course')
            ->chunkById(100, function ($enrollments) use ($cutoff, $max, &$sent) {
                foreach ($enrollments as $enrollment) {
                    $this->activity[$enrollment->course_id] ??= (new CourseReport($enrollment->course))->lastActivity();
                    $lastActivity = $this->activity[$enrollment->course_id][$enrollment->user_id] ?? $enrollment->created_at;
                    if ($lastActivity->gt($cutoff)) {
                        continue;
                    }

                    $logs = EmailLog::query()->where('template', EmailTemplateKey::CourseReminder->value)->where('status', 'sent')
                        ->where('reference_type', 'enrollment')->where('reference_id', $enrollment->id);
                    // At most $max reminders per enrollment, one per inactive period, spaced by the delay.
                    if ((clone $logs)->count() >= $max || (clone $logs)->where('created_at', '>', $lastActivity->copy()->max($cutoff))->exists()) {
                        continue;
                    }

                    $sent += (int) $this->courseReminder($enrollment);
                }
            });

        return $sent;
    }

    /** "Continue your course" email, from the schedule or sent by the course team. */
    public function courseReminder(Enrollment $enrollment): bool
    {
        $enrollment->loadMissing('user', 'course');

        return $this->send(EmailTemplateKey::CourseReminder, $enrollment->user, [
            'course' => $enrollment->course->title,
            'course_url' => route('courses.learn', $enrollment->course),
            'progress' => (string) round($enrollment->progress),
        ], $enrollment);
    }

    /** @var array<int, Collection> last activity per course, for one run */
    protected array $activity = [];

    /** Weekly summaries go out from this hour on Monday (app timezone). */
    public const WEEKLY_SUMMARY_HOUR = 7;

    /**
     * Monday-morning summary for each instructor of a published course. Sent at most once per ISO
     * week; Tuesday is a catch-up for sites whose web cron saw no visit on Monday.
     */
    public function sendWeeklySummaries(): int
    {
        $template = $this->template(EmailTemplateKey::WeeklySummary);
        $week = now()->startOfWeek(CarbonInterface::MONDAY);
        if (! $template->enabled || now()->lt($week->copy()->addHours(self::WEEKLY_SUMMARY_HOUR)) || now()->gte($week->copy()->addDays(2))) {
            return 0;
        }
        $sent = 0;

        User::query()
            ->where('is_active', true)->where('email_opt_out', false)
            ->whereHas('instructedCourses', fn ($q) => $q->published())
            ->whereNotIn('id', EmailLog::query()->where('template', EmailTemplateKey::WeeklySummary->value)->where('status', 'sent')
                ->where('created_at', '>=', $week)->whereNotNull('user_id')->select('user_id'))
            ->with(['instructedCourses' => fn ($q) => $q->published()->orderBy('title')])
            ->chunkById(50, function ($users) use (&$sent) {
                foreach ($users as $user) {
                    $sent += (int) $this->send(EmailTemplateKey::WeeklySummary, $user, $this->weeklySummaryVars(
                        $user->instructedCourses->map(fn (Course $course) => [
                            'title' => $course->title, 'url' => route('studio.courses.reports', $course),
                        ] + (new CourseReport($course))->weekly())->all(),
                    ));
                }
            });

        return $sent;
    }

    /**
     * Placeholders of the weekly summary.
     *
     * @param  array<int, array<string, mixed>>  $rows  one per course: title, url, new_enrollments, completions, active, inactive, pending_assignments, pending_quizzes
     */
    public function weeklySummaryVars(array $rows): array
    {
        $summary = collect($rows)->map(function (array $row) {
            $lines = [
                __('New enrollments') => $row['new_enrollments'],
                __('Completions') => $row['completions'],
                __('Active learners') => $row['active'],
                __('Inactive for 14+ days') => $row['inactive'],
                __('Assignments to grade') => $row['pending_assignments'],
                __('Quiz answers to review') => $row['pending_quizzes'],
            ];

            return '**'.$this->escape($row['title'])."**\n\n"
                .collect($lines)->map(fn ($value, $label) => '- '.$label.': **'.$value.'**')->implode("\n")
                ."\n\n[".__('Open the report').']('.$row['url'].')';
        })->implode("\n\n");

        return [
            'summary' => $summary,
            'period' => now()->subDays(7)->translatedFormat('j M').' – '.now()->translatedFormat('j M Y'),
            'reports_url' => route('studio.courses.index'),
        ];
    }

    /**
     * Render and send one template to one user. Never throws: failures are logged.
     *
     * @param  array<string, string>  $vars
     */
    public function send(EmailTemplateKey $key, User $user, array $vars = [], ?Model $reference = null, bool $force = false): bool
    {
        $template = $this->template($key);

        if (! $force && (! $template->enabled || ! $user->is_active || blank($user->email) || ($key->respectsOptOut() && $user->email_opt_out))) {
            return false;
        }

        MailSettings::apply();
        [$subject, $body] = $this->render($template, $user, $vars);
        $unsubscribe = $key->respectsOptOut() ? URL::signedRoute('emails.unsubscribe', ['id' => $user->id]) : null;

        $subject = mb_substr($subject, 0, 250);
        $log = ['user_id' => $user->id, 'template' => $key->value, 'recipient' => mb_substr($user->email, 0, 255), 'subject' => $subject,
            'reference_type' => $reference?->getMorphClass(), 'reference_id' => $reference?->getKey()];

        try {
            Mail::to($user->email, $user->name)->send(new TemplateMail($subject, $body, $unsubscribe));
        } catch (\Throwable $e) {
            Log::warning('Lifecycle email failed', ['template' => $key->value, 'user' => $user->id, 'error' => $e->getMessage()]);
            $this->log($log + ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)]);

            return false;
        }

        $this->log($log + ['status' => 'sent']);

        return true;
    }

    /** @return array{0: string, 1: string} */
    public function render(EmailTemplate $template, User $user, array $vars = []): array
    {
        $values = array_merge([
            'name' => $this->escape($user->name),
            'site_name' => $this->escape((string) setting('site_name')),
            'courses_url' => route('courses.index'),
            'dashboard_url' => route('dashboard'),
            'popular_courses' => '',
            'course' => '',
            'course_url' => '',
            'progress' => '',
            'certificate_url' => '',
            'email' => $this->escape($user->email),
            'set_password_url' => '',
            'announcement_title' => '',
            'announcement' => '',
            'announcement_url' => '',
        ], array_map(fn ($v) => (string) $v, $vars));
        if (isset($vars['course'])) {
            $values['course'] = $this->escape($vars['course']);
        }

        $fill = fn (string $text) => preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => $values[$m[1]] ?? $m[0], $text);
        $subject = strip_tags(str_replace('\\', '', $fill((string) $template->subject)));

        return [$subject, $fill((string) $template->body)];
    }

    /** @var array<string, EmailTemplate> */
    protected array $templates = [];

    public function template(EmailTemplateKey $key): EmailTemplate
    {
        return $this->templates[$key->value] ??= EmailDefaults::template($key);
    }

    protected function alreadySent(EmailTemplateKey $key, Model $reference): bool
    {
        return EmailLog::query()->where('template', $key->value)->where('status', 'sent')
            ->where('reference_type', $reference->getMorphClass())->where('reference_id', $reference->getKey())->exists();
    }

    /** Writing the log must never undo or repeat a send, so failures here are only reported. */
    protected function log(array $attributes): void
    {
        rescue(fn () => EmailLog::query()->create($attributes));
    }

    protected function popularCourses(): string
    {
        return Course::published()->where('upcoming', false)->orderByDesc('enrollments_count')->take(3)->get()
            ->map(fn ($c) => '- ['.$this->escape($c->title).']('.route('courses.show', $c).')')
            ->implode("\n");
    }

    /** Rich text HTML as escaped Markdown text that keeps its paragraphs and line breaks. */
    protected function plainText(string $html): string
    {
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $html = preg_replace('#</(p|h[1-6]|li|blockquote|tr|div|figure)>#i', "$0\n\n", $html);
        $lines = explode("\n", html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", array_map(fn ($line) => $this->escape(trim($line)), $lines))));
    }

    /** Neutralise Markdown/HTML in user-provided values (names, titles). */
    protected function escape(string $value): string
    {
        // ":" too, so a URL inside a name is not auto-linked.
        return preg_replace('/([\\\\`*_\[\]<>#|!:])/', '\\\\$1', $value);
    }
}
