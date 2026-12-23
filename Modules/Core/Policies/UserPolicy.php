<?php

namespace Modules\Core\Policies;

use App\Models\User;
use Modules\Core\Enums\CorePermission;

class UserPolicy
{
    /**
     * Users cannot edit themselves or anyone more powerful, so nobody can raise their own access
     * and at least one user with full access always remains.
     */
    public function update(User $user, User $target): bool
    {
        return ! $user->is($target)
            && $user->can(CorePermission::ManageUsers)
            && ($user->hasFullAccess() || ! $target->hasFullAccess())
            && $user->holdsPermissions($target->permissions());
    }
}
