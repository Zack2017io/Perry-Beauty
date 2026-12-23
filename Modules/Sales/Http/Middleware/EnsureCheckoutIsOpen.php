<?php

namespace Modules\Sales\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Payments\Services\PaymentSettings;
use Symfony\Component\HttpFoundation\Response;

class EnsureCheckoutIsOpen
{
    public function __construct(private readonly PaymentSettings $payments) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        return $this->payments->isOpen() ? $next($request) : to_route('shop.bag');
    }
}
