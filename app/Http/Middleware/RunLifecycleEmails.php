<?php

namespace App\Http\Middleware;

use App\Services\LifecycleMailer;
use App\Services\NewsletterService;
use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Web cron": at most once an hour, after a response has been sent, run the time-based lifecycle
 * emails. Hosts without a scheduler cron still send reminders; with a cron (schedule:run) both
 * paths share the same hourly lock (LifecycleMailer::HOURLY_LOCK).
 */
class RunLifecycleEmails
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Remember the public address once, so emails sent from the console get correct links.
        // Only an admin's own visit counts, so a visitor cannot plant another host.
        if (! setting('site_url') && ! app()->runningUnitTests() && $request->isMethod('GET') && $request->user()?->isAdmin()) {
            rescue(fn () => app(Settings::class)->set(['site_url' => $request->getSchemeAndHttpHost()]), report: false);
        }

        if (! app()->runningUnitTests() && setting('mail_enabled') && Cache::add(LifecycleMailer::HOURLY_LOCK, true, now()->addHour())) {
            // always: also after error responses, otherwise the hour's lock is taken and nothing is sent.
            defer(fn () => app(LifecycleMailer::class)->runScheduled(), always: true);
        }

        // Newsletter campaigns go out in small batches, checked at most once a minute.
        if (! app()->runningUnitTests() && setting('mail_enabled') && Cache::add(NewsletterService::TICK, true, now()->addMinute())) {
            defer(function () {
                $newsletter = app(NewsletterService::class);
                if ($newsletter->hasWork()) {
                    $newsletter->processBatch();
                }
            }, always: true);
        }

        return $response;
    }
}
