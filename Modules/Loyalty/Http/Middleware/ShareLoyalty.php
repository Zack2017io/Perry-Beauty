<?php

namespace Modules\Loyalty\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Loyalty\Services\LoyaltyProgram;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the shop whether to link to the rewards page.
 */
class ShareLoyalty
{
    public function __construct(private readonly LoyaltyProgram $program) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('hasRewards', fn (): bool => $this->program->isOn());

        return $next($request);
    }
}
