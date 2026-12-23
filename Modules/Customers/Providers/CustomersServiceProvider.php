<?php

namespace Modules\Customers\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Customers\Http\Middleware\ShareCustomer;

class CustomersServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        // Pages that need a signed-in customer. "auth.session" signs out other devices after a password change.
        Route::middlewareGroup('customer', ['auth:customer', 'auth.session']);
        Route::pushMiddlewareToGroup('shop', ShareCustomer::class);

        $this->limitAttempts();
        $this->loadModule(__DIR__.'/..');
    }

    private function limitAttempts(): void
    {
        RateLimiter::for('customer-sign-in', fn (Request $request): array => [
            Limit::perMinute(5)->by('customer|'.Str::lower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by('customer|'.$request->ip()),
        ]);
    }
}
