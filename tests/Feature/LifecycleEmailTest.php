<?php

use App\Enums\EmailTemplateKey;
use App\Mail\TemplateMail;
use App\Models\Course;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\LifecycleMailer;
use App\Services\ProgressService;
use App\Support\EmailDefaults;
use App\Support\MailSettings;
use App\Support\Markdown;
use App\Support\Settings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    Mail::fake();
    $this->withoutDefer();
    app(Settings::class)->set(['mail_enabled' => true]);
});

function student(array $attrs = []): User
{
    $user = User::factory()->create($attrs);
    $user->assignRole('student');

    return $user;
}

it('sends a welcome email after sign up', function () {
    $this->post(route('register'), [
        'name' => 'Deniz Yıldız', 'email' => 'deniz@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
    ]);

    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo('deniz@example.com') && str_contains($m->subjectLine, 'Deniz Yıldız'));
    expect(EmailLog::where('template', 'welcome')->where('status', 'sent')->count())->toBe(1);
});

it('does not send disabled emails', function () {
    EmailDefaults::ensure();
    EmailTemplate::where('key', 'welcome')->update(['enabled' => false]);

    $this->post(route('register'), [
        'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
    ]);

    Mail::assertNothingSent();
});

it('congratulates learners who complete a course', function () {
    $course = Course::factory()->withLessons(1, 1)->create(['title' => 'Bitirilen Eğitim', 'enable_certification' => true]);
    $user = student();
    $user->enrollments()->create(['course_id' => $course->id]);

    app(ProgressService::class)->markComplete($user, $course->firstLesson());

    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($user->email) && str_contains($m->subjectLine, 'Bitirilen Eğitim') && str_contains($m->bodyMarkdown, '/certificates/'));
});

it('nudges new learners who have not enrolled, once, and respects opt-out', function () {
    $mailer = app(LifecycleMailer::class);
    Course::factory()->create(['title' => 'Önerilen Eğitim']);

    $waiting = student(['created_at' => now()->subDays(4)]);
    $tooNew = student(['created_at' => now()->subDay()]);
    $tooOld = student(['created_at' => now()->subDays(60)]);
    $optedOut = student(['created_at' => now()->subDays(4), 'email_opt_out' => true]);
    $enrolled = student(['created_at' => now()->subDays(4)]);
    $enrolled->enrollments()->create(['course_id' => Course::first()->id]);

    expect($mailer->runScheduled())->toBe(1);
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($waiting->email) && str_contains($m->bodyMarkdown, 'Önerilen Eğitim') && $m->unsubscribeUrl);
    foreach ([$tooNew, $tooOld, $optedOut, $enrolled] as $u) {
        Mail::assertNotSent(TemplateMail::class, fn ($m) => $m->hasTo($u->email));
    }

    expect($mailer->runScheduled())->toBe(0); // only once
});

it('reminds learners who left a course unfinished, spaced and capped', function () {
    $mailer = app(LifecycleMailer::class);
    $course = Course::factory()->withLessons(1, 3)->create(['title' => 'Yarım Eğitim']);
    $user = student();
    $enrollment = $user->enrollments()->create(['course_id' => $course->id]);
    $enrollment->forceFill(['created_at' => now()->subDays(20)])->save();
    app(ProgressService::class)->markComplete($user, $course->firstLesson());
    LessonProgress::query()->update(['completed_at' => now()->subDays(10)]);

    $active = student();
    $activeEnrollment = $active->enrollments()->create(['course_id' => $course->id]);
    $activeEnrollment->forceFill(['created_at' => now()->subDays(20)])->save();
    app(ProgressService::class)->markComplete($active, $course->firstLesson()); // progress today

    expect($mailer->sendCourseReminders())->toBe(1);
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($user->email) && str_contains($m->subjectLine, 'Yarım Eğitim') && str_contains($m->bodyMarkdown, '%33'));

    // Not again within the waiting period…
    expect($mailer->sendCourseReminders())->toBe(0);
    // …but once more after another period, then never more than max_sends (2).
    EmailLog::query()->update(['created_at' => now()->subDays(8)]);
    expect($mailer->sendCourseReminders())->toBe(1);
    EmailLog::query()->update(['created_at' => now()->subDays(30)]);
    expect($mailer->sendCourseReminders())->toBe(0);
});

it('escapes learner names so they cannot inject markdown or html', function () {
    $user = student(['name' => '[Tıkla](https://evil.test) <b>x</b>']);
    [$subject, $body] = app(LifecycleMailer::class)->render(EmailDefaults::template(EmailTemplateKey::Welcome), $user);

    $html = Markdown::render($body);
    expect($html)->not->toContain('href="https://evil.test"')->not->toContain('<b>x</b>');
});

it('unsubscribes with a signed link only', function () {
    $user = student();

    $this->get(route('emails.unsubscribe', ['id' => $user->id]))->assertForbidden();
    $this->post(route('emails.unsubscribe', ['id' => $user->id]))->assertForbidden();

    // Opening the link (or a mail scanner prefetching it) only asks for confirmation.
    $this->get(URL::signedRoute('emails.unsubscribe', ['id' => $user->id]))->assertOk()->assertSee(__('Unsubscribe from reminder and announcement emails'));
    expect($user->fresh()->email_opt_out)->toBeFalse();

    // One-click unsubscribe from the mail client: a POST without a session or CSRF token.
    $this->post(URL::signedRoute('emails.unsubscribe', ['id' => $user->id]), ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect($user->fresh()->email_opt_out)->toBeTrue();
});

it('does not send scheduled emails while sending is off, and sends the completion email once', function () {
    app(Settings::class)->set(['mail_enabled' => false]);
    student(['created_at' => now()->subDays(4)]);
    expect(app(LifecycleMailer::class)->runScheduled())->toBe(0);

    $enrollment = app(EnrollmentService::class)->enroll(student(), Course::factory()->create());
    $mailer = app(LifecycleMailer::class);
    expect($mailer->courseCompleted($enrollment))->toBeTrue()
        ->and($mailer->courseCompleted($enrollment))->toBeFalse();
});

it('keeps sending when a subject is longer than the log column', function () {
    $user = student(['name' => str_repeat('Ç', 250)]);
    expect(app(LifecycleMailer::class)->welcome($user))->toBeTrue()
        ->and(EmailLog::where('user_id', $user->id)->value('subject'))->toHaveLength(250);
});

it('lets admins manage templates and SMTP settings from the panel', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin)->get(route('studio.emails.index'))->assertOk()->assertSee(__('Welcome email'));

    $template = EmailTemplate::where('key', 'course_reminder')->first();
    $this->put(route('studio.emails.update', $template), ['enabled' => 0, 'subject' => 'Yeni konu {{name}}', 'body' => 'Merhaba', 'delay_days' => 5, 'max_sends' => 3])->assertRedirect();
    expect($template->fresh())->enabled->toBeFalse()->delay_days->toBe(5);

    $this->post(route('studio.emails.preview', $template), ['subject' => 'Önizleme {{name}}', 'body' => '**Kalın**'])
        ->assertOk()->assertSee('Önizleme '.$admin->name, false)->assertSee('<strong>Kalın</strong>', false);

    $this->put(route('studio.emails.settings'), [
        'mail_enabled' => 1, 'mail_driver' => 'smtp', 'mail_host' => 'smtp.example.com', 'mail_port' => 587, 'mail_encryption' => 'tls',
        'mail_username' => 'noreply@example.com', 'mail_password' => 'gizli-sifre', 'mail_from_address' => 'noreply@example.com',
    ])->assertRedirect();

    $stored = app(Settings::class)->get('mail_password');
    expect($stored)->not->toBe('gizli-sifre')->and(Crypt::decryptString($stored))->toBe('gizli-sifre');

    // An empty password field keeps the stored one.
    $this->put(route('studio.emails.settings'), ['mail_enabled' => 1, 'mail_driver' => 'smtp', 'mail_host' => 'smtp.example.com', 'mail_encryption' => 'tls', 'mail_from_address' => 'noreply@example.com']);
    expect(Crypt::decryptString(app(Settings::class)->get('mail_password')))->toBe('gizli-sifre');

    MailSettings::apply();
    expect(config('mail.default'))->toBe('smtp')->and(config('mail.mailers.smtp.host'))->toBe('smtp.example.com')
        ->and(config('mail.mailers.smtp.password'))->toBe('gizli-sifre');

    $this->get(route('studio.emails.index'))->assertDontSee('gizli-sifre');
});

it('keeps the email screens away from non-admins', function () {
    $this->actingAs(userWithRole('moderator'))->get(route('studio.emails.index'))->assertForbidden();
});
