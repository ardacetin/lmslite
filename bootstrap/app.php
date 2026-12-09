<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RunLifecycleEmails;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hosting providers terminate TLS at a proxy; trust it for the scheme and the client IP.
        // X-Forwarded-Host/Port are deliberately not trusted: a CDN can pass client-sent values
        // through, which would let anyone poison absolute URLs such as password reset links.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            SetLocale::class,
            EnsureUserIsActive::class,
            RunLifecycleEmails::class,
        ]);
        // Sign out other sessions when a user's password changes (reset or settings).
        $middleware->appendToGroup('web', AuthenticateSession::class);
        // One-click unsubscribe (RFC 8058) is POSTed by mail clients without a session;
        // the route is protected by its URL signature instead.
        $middleware->validateCsrfTokens(except: ['email/unsubscribe/*']);
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
