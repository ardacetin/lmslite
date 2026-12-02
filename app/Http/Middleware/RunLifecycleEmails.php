<?php

namespace App\Http\Middleware;

use App\Services\LifecycleMailer;
use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Web cron": at most once an hour, after a response has been sent, run the time-based lifecycle
 * emails. Hosts without a scheduler cron still send reminders; with a cron (schedule:run) both
 * paths share the same hourly lock.
 */
class RunLifecycleEmails
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Remember the public address once, so emails sent from the console get correct links.
        if (! setting('site_url') && ! app()->runningUnitTests() && $request->isMethod('GET')) {
            rescue(fn () => app(Settings::class)->set(['site_url' => $request->getSchemeAndHttpHost()]), report: false);
        }

        if (! app()->runningUnitTests() && setting('mail_enabled') && Cache::add('lms:lifecycle-emails', true, now()->addHour())) {
            defer(fn () => app(LifecycleMailer::class)->runScheduled());
        }

        return $response;
    }
}
