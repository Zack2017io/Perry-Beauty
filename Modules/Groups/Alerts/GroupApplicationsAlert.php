<?php

namespace Modules\Groups\Alerts;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Core\Contracts\AdminAlert;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Groups\Enums\GroupPermission;
use Modules\Groups\Models\GroupMember;

class GroupApplicationsAlert implements AdminAlert
{
    public function for(User $user): ?array
    {
        if (! $user->can(GroupPermission::ManageMembers) || ! $count = GroupMember::query()->where('status', ApplicationStatus::Applied)->count()) {
            return null;
        }

        return [
            'message' => $count.' '.Str::plural('application', $count).' to a customer group to check',
            'href' => route('admin.groups.members.index', ['status' => ApplicationStatus::Applied->value], false),
        ];
    }
}
