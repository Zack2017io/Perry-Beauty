<?php

namespace Modules\Groups\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Groups\Models\GroupMember;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the account pages which group the customer applied to or is in.
 */
class ShareGroup
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('membership', function () use ($request): ?array {
            $customer = $request->user('customer');
            $member = $customer ? GroupMember::query()->with('group:id,name')->where('customer_id', $customer->id)->first() : null;

            return $member ? ['name' => $member->group->name, 'isMember' => $member->status === ApplicationStatus::Approved] : null;
        });

        return $next($request);
    }
}
