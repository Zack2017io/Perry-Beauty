<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeaders::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request): string => route($request->is('admin', 'admin/*') ? 'login' : 'shop.account.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kept out of the session when a form is sent back with errors.
        $exceptions->dontFlash(['secret_key']);
    })->create();
