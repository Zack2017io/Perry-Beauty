<?php

namespace Modules\Sales\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Payments\Services\PaymentSettings;
use Modules\Sales\Services\Bag;
use Symfony\Component\HttpFoundation\Response;

class ShareBag
{
    public function __construct(
        private readonly Bag $bag,
        private readonly PaymentSettings $payments,
    ) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('bag', fn (): array => ['count' => $this->bag->count(), 'canCheckout' => $this->payments->isOpen()]);

        return $next($request);
    }
}
