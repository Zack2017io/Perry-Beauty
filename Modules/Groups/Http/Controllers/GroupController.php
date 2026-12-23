<?php

namespace Modules\Groups\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Core\Services\Notify;
use Modules\Groups\Http\Requests\GroupApplicationRequest;
use Modules\Groups\Models\CustomerGroup;
use Modules\Groups\Models\GroupMember;
use Modules\Groups\Services\GroupMembers;

class GroupController
{
    /** What the group offers, for everyone. */
    public function about(CustomerGroup $group): Response
    {
        abort_unless($group->is_open, 404);

        return Inertia::render('shop/Group', ['group' => $group->only(['name', 'slug', 'intro'])]);
    }

    public function create(CustomerGroup $group): Response
    {
        abort_unless($group->is_open, 404);

        return Inertia::render('shop/account/GroupApplication', ['group' => $group->only(['name', 'slug', 'questions'])]);
    }

    public function store(GroupApplicationRequest $request, CustomerGroup $group, GroupMembers $members): RedirectResponse
    {
        abort_unless($group->is_open, 404);
        $members->apply($request->user('customer'), $group, $request->validated('answers') ?? []);
        Notify::success('Your application was sent.');

        return to_route('shop.account.group');
    }

    public function show(Request $request): Response
    {
        $member = GroupMember::query()->with('group')->where('customer_id', $request->user('customer')->id)->firstOrFail();

        return Inertia::render('shop/account/Group', [
            'status' => $member->status,
            'terms' => $member->status === ApplicationStatus::Approved ? $member->group->only(['tiers', 'minimum_quantity', 'minimum_subtotal']) : null,
        ]);
    }
}
