<?php

namespace Modules\Groups\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Core\Services\Notify;
use Modules\Core\Support\Like;
use Modules\Groups\Models\CustomerGroup;
use Modules\Groups\Models\GroupMember;
use Modules\Groups\Services\GroupMembers;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GroupMemberController
{
    public function __construct(private readonly GroupMembers $members) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->enum('status', ApplicationStatus::class);

        return Inertia::render('admin/groups/Members', [
            'filters' => ['search' => $search, 'status' => $status],
            'members' => GroupMember::query()->with('customer:id,name,email', 'group:id,name')
                ->when($search !== '', fn ($query) => $query->whereHas('customer', fn ($customer) => $customer->whereAny(['name', 'email'], 'ilike', Like::contains($search))))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('updated_at')->latest('id')->paginate(50)->withQueryString()
                ->through(fn (GroupMember $member): array => [
                    ...$member->only(['id', 'status']), ...$member->customer->only(['name', 'email']), 'group' => $member->group->name,
                ]),
        ]);
    }

    public function show(GroupMember $member): Response
    {
        return Inertia::render('admin/groups/Member', [
            'member' => [
                ...$member->only(['id', 'status', 'customer_group_id']),
                ...$member->customer->only(['name', 'email']),
                // A file is opened by its number, so its path stays here.
                'answers' => array_map(fn (array $answer): array => $answer['type'] === 'file' ? [...$answer, 'value' => $answer['value'] !== null] : $answer, $member->answers),
            ],
            'groups' => CustomerGroup::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, GroupMember $member): RedirectResponse
    {
        $this->members->approve($member, (int) $request->validate(['customer_group_id' => ['required', 'integer', 'exists:customer_groups,id']])['customer_group_id']);
        Notify::success("{$member->customer->name} was saved.");

        return to_route('admin.groups.members.show', $member);
    }

    public function destroy(GroupMember $member): RedirectResponse
    {
        $this->members->stop($member);
        Notify::success("{$member->customer->name} is now {$member->status->value}.");

        return to_route('admin.groups.members.show', $member);
    }

    /** Sent as a download, never opened as a page of this site. */
    public function file(GroupMember $member, int $number): StreamedResponse
    {
        $answer = Arr::get($member->answers, $number);
        abort_unless($answer && $answer['type'] === 'file' && $answer['value'], 404);

        return Storage::disk('local')->download($answer['value'], "application-{$member->id}-{$number}.".pathinfo($answer['value'], PATHINFO_EXTENSION));
    }
}
