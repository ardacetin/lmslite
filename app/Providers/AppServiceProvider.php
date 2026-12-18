<?php

namespace App\Providers;

use App\Listeners\LmsEventSubscriber;
use App\Listeners\WebhookEventSubscriber;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\Quiz;
use App\Models\User;
use App\Services\NewsletterService;
use App\Support\MailSettings;
use App\Support\Settings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Mail\MailManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        // A course going live prepares (or sends) the "new course" newsletter, once per course.
        Course::saved(function (Course $course) {
            if ($course->published && ($course->wasRecentlyCreated || $course->wasChanged('published'))) {
                rescue(fn () => app(NewsletterService::class)->courseLaunched($course));
            }
        });

        Relation::enforceMorphMap([
            'user' => User::class,
            'course' => Course::class,
            'lesson' => Lesson::class,
            'quiz' => Quiz::class,
            'assignment' => Assignment::class,
            'batch' => Batch::class,
            'live_class' => LiveClass::class,
            'certificate' => Certificate::class,
            'enrollment' => Enrollment::class,
            'course_announcement' => CourseAnnouncement::class,
        ]);

        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Admins can do everything.
        Gate::before(fn (User $user) => $user->isAdmin() ? true : null);

        Gate::define('access-studio', fn (User $user) => $user->isStaff());
        Gate::define('moderate', fn (User $user) => $user->isModerator());
        // SCORM / H5P packages carry their own scripts that run on this site, so only teaching staff
        // (instructors, moderators, admins) add them, and only to lessons of courses they may edit.
        Gate::define('upload-packages', fn (User $user) => $user->isInstructor());
        Gate::define('teach', fn (User $user) => $user->isInstructor());
        Gate::define('evaluate', fn (User $user) => $user->isEvaluator());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());

        Event::subscribe(LmsEventSubscriber::class);
        Event::subscribe(WebhookEventSubscriber::class);

        // REST API: 120 requests a minute per token. The per-address limit slows down token guessing.
        RateLimiter::for('api-token', fn (Request $request) => [
            Limit::perMinute(120)->by('api-token:'.hash('sha256', (string) $request->bearerToken())),
            Limit::perMinute(600)->by('api-ip:'.$request->ip()),
        ]);

        // Resend is reached through its HTTP API with our own transport (no SDK needed).
        $this->callAfterResolving('mail.manager', fn (MailManager $mail) => $mail->extend('resend', fn () => MailSettings::resendTransport()));

        // Mail and URL settings come from the panel, not from .env.
        if (! $this->app->runningUnitTests()) {
            // Mail settings are applied when the mailer is first used, not at boot, so
            // `config:cache` never writes the decrypted SMTP password to bootstrap/cache.
            $this->app->afterResolving('mail.manager', fn () => rescue(fn () => MailSettings::apply(), report: false));
            try {
                if ($url = setting('site_url')) {
                    config(['app.url' => $url]);
                    if ($this->app->runningInConsole()) {
                        URL::forceRootUrl($url);
                    }
                }
            } catch (\Throwable) {
                // Database not ready yet (fresh install / migrations).
            }
        }

        // Password reset links use the configured site address, never request headers.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(setting('site_url') ?: url('/'), '/')
            .route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));

        Paginator::defaultView('components.ui.pagination');
        Paginator::defaultSimpleView('components.ui.pagination');

        // Settings is a singleton that keeps its values in memory and refreshes them on save.
        View::composer('*', fn ($view) => $view->with('lmsSettings', app(Settings::class)->all()));
    }
}
