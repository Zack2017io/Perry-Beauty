<?php

namespace Modules\Ambassadors\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Ambassadors\Services\AmbassadorProgram;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the shop whether to link to the ambassador page.
 */
class ShareAmbassadors
{
    public function __construct(private readonly AmbassadorProgram $program) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('hasAmbassadors', fn (): bool => $this->program->isOn());

        return $next($request);
    }
}
