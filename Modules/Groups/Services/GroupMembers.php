<?php

namespace Modules\Groups\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Core\Models\AuditEvent;
use Modules\Customers\Models\Customer;
use Modules\Groups\Models\CustomerGroup;
use Modules\Groups\Models\GroupMember;
use Modules\Groups\Notifications\GroupMail;

/**
 * Takes applications, and lets customers in and out of groups.
 */
class GroupMembers
{
    /** @param  array<int, mixed>  $answers  By the number of the question. */
    public function apply(Customer $customer, CustomerGroup $group, array $answers): void
    {
        DB::transaction(function () use ($customer, $group, $answers): void {
            // Makes a double click wait for the first one.
            Customer::query()->whereKey($customer->id)->lockForUpdate()->first();
            $member = GroupMember::query()->firstOrNew(['customer_id' => $customer->id]);

            if (in_array($member->status, [ApplicationStatus::Applied, ApplicationStatus::Approved], true)) {
                throw ValidationException::withMessages(['answers' => 'You have already applied, or are already in a group.']);
            }

            $old = $this->files($member);
            $member->fill(['customer_group_id' => $group->id, 'status' => ApplicationStatus::Applied, 'answers' => $this->store($group, $answers)])->save();
            DB::afterCommit(fn () => Storage::disk('local')->delete($old));
        });
    }

    /** Lets someone in, or moves a member to another group. */
    public function approve(GroupMember $member, int $groupId): void
    {
        $isNew = $member->status !== ApplicationStatus::Approved;
        $this->change($member, ['status' => ApplicationStatus::Approved, 'customer_group_id' => $groupId]);

        if ($isNew) {
            $member->customer->notify(new GroupMail('group_approved_email', $member->load('group')->group->name));
        }
    }

    /** Turns an application down, or takes a member's prices away. */
    public function stop(GroupMember $member): void
    {
        $isApplication = $member->status === ApplicationStatus::Applied;
        $this->change($member, ['status' => $isApplication ? ApplicationStatus::Declined : ApplicationStatus::Ended]);

        if ($isApplication) {
            $member->customer->notify(new GroupMail('group_declined_email', $member->group->name));
        }
    }

    /** @param  array<string, mixed>  $values */
    private function change(GroupMember $member, array $values): void
    {
        DB::transaction(function () use ($member, $values): void {
            $before = $member->only(array_keys($values));
            $member->update($values);

            AuditEvent::record('group_member.updated', $member, ['before' => $before, 'after' => $member->only(array_keys($values))]);
        });
    }

    /**
     * Keeps the question with each answer, because the form can change later.
     *
     * @param  array<int, mixed>  $answers
     * @return list<array{label: string, type: string, value: ?string}>
     */
    private function store(CustomerGroup $group, array $answers): array
    {
        return array_map(fn (array $question, int $number): array => [
            'label' => $question['label'],
            'type' => $question['type'],
            'value' => ($answers[$number] ?? null) instanceof UploadedFile
                ? ($answers[$number]->store('group-applications', 'local') ?: throw new \RuntimeException('Could not save a document.'))
                : $answers[$number] ?? null,
        ], $group->questions, array_keys($group->questions));
    }

    /** @return list<string> */
    private function files(GroupMember $member): array
    {
        return collect($member->answers)->where('type', 'file')->pluck('value')->filter()->values()->all();
    }
}
