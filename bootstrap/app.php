<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Keep Laravel's built-in web, CSRF and auth middleware, but send
        // unauthenticated dispatch requests to our custom staff login page.
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('dispatch.login'));
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->redirectUsersTo(fn () => route('dispatch.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Keep framework defaults; production errors are logged, not displayed.
    })
    ->create();
