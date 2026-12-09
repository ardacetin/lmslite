<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser hardening headers for every response, plus a redirect from the "www." host to the
 * configured one so search engines see a single version of each page.
 *
 * A strict script-src is left out on purpose: the theme and accessibility scripts run inline
 * before paint and Alpine evaluates expressions, so it would need nonces throughout the views.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        if ($host && $request->getHost() === 'www.'.$host && in_array($request->method(), ['GET', 'HEAD'], true)) {
            return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri(), 301);
        }

        $response = $next($request);

        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
        }

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
