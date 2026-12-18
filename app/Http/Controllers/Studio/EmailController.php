<?php

namespace App\Http\Controllers\Studio;

use App\Enums\EmailTemplateKey;
use App\Http\Controllers\Controller;
use App\Mail\TemplateMail;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\LifecycleMailer;
use App\Support\EmailDefaults;
use App\Support\MailSettings;
use App\Support\Markdown;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class EmailController extends Controller
{
    public function index()
    {
        EmailDefaults::ensure();

        $templates = EmailTemplate::query()->get()->sortBy(fn ($t) => array_search($t->key, EmailTemplateKey::cases(), true))->values();
        $stats = EmailLog::query()->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('template, status, count(*) as c')->groupBy('template', 'status')->get()
            ->groupBy('template')->map(fn ($rows) => $rows->pluck('c', 'status'));

        return view('studio.emails.index', [
            'templates' => $templates,
            'stats' => $stats,
            'settings' => app(Settings::class)->all(),
            'hasPassword' => filled(setting('mail_password')),
            'hasResendKey' => filled(setting('resend_api_key')),
            'presets' => MailSettings::SMTP_PRESETS,
            'logs' => EmailLog::query()->with('user')->latest()->take(15)->get(),
            'verificationOn' => User::verificationRequired(),
        ]);
    }

    public function edit(EmailTemplate $template)
    {
        return view('studio.emails.edit', ['template' => $template]);
    }

    public function update(Request $request, EmailTemplate $template)
    {
        $data = $request->validate([
            'enabled' => ['boolean'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:20000'],
            'delay_days' => [$template->key->isScheduled() ? 'required' : 'nullable', 'integer', 'min:1', 'max:90'],
            'max_sends' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);
        if ($template->key->isRequired()) {
            unset($data['enabled']);
        }
        if (! $template->key->isScheduled()) {
            unset($data['delay_days'], $data['max_sends']);
        }
        $template->update($data);

        return back()->with('success', __('Email template saved.'));
    }

    public function toggle(EmailTemplate $template)
    {
        abort_if($template->key->isRequired(), 422);
        $template->update(['enabled' => ! $template->enabled]);

        return back()->with('success', $template->enabled ? __('Email enabled.') : __('Email disabled.'));
    }

    /** HTML preview with sample data, shown in an iframe. */
    public function preview(Request $request, EmailTemplate $template, LifecycleMailer $mailer)
    {
        $template->fill($request->only('subject', 'body'));
        [$subject, $body] = $mailer->render($template, $request->user(), $this->sampleVars($template->key, $mailer));

        return response(view('emails.template', [
            'html' => '<p style="margin:0 0 16px;font-size:12px;color:#8a8a8a;">'.e(__('Subject')).': <strong style="color:#171717;">'.e($subject).'</strong></p>'.Markdown::render($body),
            'unsubscribeUrl' => $template->key->respectsOptOut() ? '#' : null,
        ])->render());
    }

    public function test(Request $request, EmailTemplate $template, LifecycleMailer $mailer)
    {
        MailSettings::refresh();
        [$subject, $body] = $mailer->render($template, $request->user(), $this->sampleVars($template->key, $mailer));

        try {
            Mail::to($request->user()->email)->send(new TemplateMail('[TEST] '.$subject, $body));
        } catch (\Throwable $e) {
            return back()->with('error', __('Sending failed: :error', ['error' => mb_substr($e->getMessage(), 0, 200)]));
        }

        return back()->with('success', MailSettings::isLive()
            ? __('Test email sent to :email.', ['email' => $request->user()->email])
            : __('Mail sending is off, so the test email was written to the log instead.'));
    }

    public function updateSettings(Request $request, Settings $settings)
    {
        $on = $request->boolean('mail_enabled');
        $driver = $request->input('mail_driver');

        $data = $request->validate([
            'mail_enabled' => ['boolean'],
            'mail_driver' => ['required', Rule::in(MailSettings::DRIVERS)],
            'mail_host' => ['nullable', Rule::requiredIf($on && $driver === 'smtp'), 'string', 'max:190'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_encryption' => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'resend_api_key' => ['nullable', Rule::requiredIf($on && $driver === 'resend' && blank(setting('resend_api_key'))), 'string', 'starts_with:re_', 'max:200'],
            'mail_from_address' => ['nullable', 'required_if:mail_enabled,1', 'email'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],
            'remove_password' => ['nullable', 'boolean'],
            'remove_resend_key' => ['nullable', 'boolean'],
        ], [
            'resend_api_key.starts_with' => __('Resend API keys start with re_.'),
        ]);

        // Secrets are write-only: keep the stored value unless a new one is typed.
        foreach (['mail_password' => 'remove_password', 'resend_api_key' => 'remove_resend_key'] as $field => $remove) {
            if ($request->boolean($remove)) {
                $data[$field] = null;
            } elseif (filled($data[$field] ?? null)) {
                $data[$field] = Crypt::encryptString(trim($data[$field]));
            } else {
                unset($data[$field]);
            }
            unset($data[$remove]);
        }

        $settings->set($data);

        if ($request->boolean('verify')) {
            [$ok, $message] = MailSettings::verify();

            return back()->with($ok ? 'success' : 'error', __('Mail settings saved.').' '.$message);
        }

        return back()->with('success', __('Mail settings saved.'));
    }

    public function sendTest(Request $request)
    {
        MailSettings::refresh();
        try {
            Mail::to($request->user()->email)->send(new TemplateMail(
                __('Test email from :site', ['site' => setting('site_name')]),
                __('If you can read this, mail sending works.'),
            ));
        } catch (\Throwable $e) {
            return back()->with('error', __('Sending failed: :error', ['error' => mb_substr($e->getMessage(), 0, 200)]));
        }

        return back()->with('success', MailSettings::isLive()
            ? __('Test email sent to :email.', ['email' => $request->user()->email])
            : __('Mail sending is off, so the test email was written to the log instead.'));
    }

    public function logs(Request $request)
    {
        return view('studio.emails.logs', [
            'logs' => EmailLog::query()->with('user')
                ->when($request->query('template'), fn ($q, $t) => $q->where('template', $t))
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(30)->withQueryString(),
        ]);
    }

    protected function sampleVars(EmailTemplateKey $key, LifecycleMailer $mailer): array
    {
        return match ($key) {
            EmailTemplateKey::EnrollNudge => ['popular_courses' => "- [Laravel ile Modern Web Geliştirme](#)\n- [Python'a Giriş](#)"],
            EmailTemplateKey::VerifyEmail => ['verification_url' => route('verification.notice')],
            EmailTemplateKey::Invitation => ['set_password_url' => route('login')],
            EmailTemplateKey::CourseReminder => ['course' => 'Laravel ile Modern Web Geliştirme', 'course_url' => route('courses.index'), 'progress' => '42'],
            EmailTemplateKey::CourseCompleted => ['course' => 'Laravel ile Modern Web Geliştirme', 'course_url' => route('courses.index'), 'certificate_url' => '['.__('View your certificate').'](#)'],
            EmailTemplateKey::CourseAnnouncement => ['course' => 'Laravel ile Modern Web Geliştirme', 'announcement_title' => __('Live session on Friday'), 'announcement' => __('We will go over the questions from this week in a live session on Friday at 20:00.'), 'announcement_url' => route('courses.index')],
            EmailTemplateKey::WeeklySummary => $this->sampleWeeklySummary($mailer),
            default => [],
        };
    }

    protected function sampleWeeklySummary(LifecycleMailer $mailer): array
    {
        return $mailer->weeklySummaryVars([[
            'title' => 'Laravel ile Modern Web Geliştirme', 'url' => route('studio.courses.index'), 'new_enrollments' => 12, 'completions' => 3, 'active' => 41,
            'inactive' => 7, 'pending_assignments' => 2, 'pending_quizzes' => 1,
        ]]);
    }
}
