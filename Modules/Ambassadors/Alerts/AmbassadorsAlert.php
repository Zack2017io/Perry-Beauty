<?php

namespace Modules\Ambassadors\Alerts;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Ambassadors\Enums\AmbassadorPermission;
use Modules\Ambassadors\Models\Ambassador;
use Modules\Core\Contracts\AdminAlert;
use Modules\Core\Enums\ApplicationStatus;

class AmbassadorsAlert implements AdminAlert
{
    public function for(User $user): ?array
    {
        if (! $user->can(AmbassadorPermission::ManageAmbassadors) || ! $count = Ambassador::query()->where('status', ApplicationStatus::Applied)->count()) {
            return null;
        }

        return [
            'message' => $count.' ambassador '.Str::plural('application', $count).' to check',
            'href' => route('admin.ambassadors.index', ['status' => ApplicationStatus::Applied->value], false),
        ];
    }
}
