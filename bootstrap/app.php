<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai header reverse proxy (HTTPS) saat deploy di Railway / PaaS
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'seller.approved' => \App\Http\Middleware\EnsureApprovedSeller::class,
            'otp.verified' => \App\Http\Middleware\EnsureOtpVerified::class,
        ]);

        // Webhook Midtrans dikecualikan dari verifikasi CSRF
        $middleware->validateCsrfTokens(except: ['api/payments/webhook']);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(fn (Request $request) => match ($request->user()?->role) {
            'admin' => route('admin.dashboard'),
            default => route('home'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();
