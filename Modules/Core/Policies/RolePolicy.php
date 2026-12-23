<?php

namespace Modules\Core\Policies;

use App\Models\User;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Models\Role;

class RolePolicy
{
    public function update(User $user, Role $role): bool
    {
        return $user->can(CorePermission::ManageRoles) && $this->assign($user, $role);
    }

    /** Losing the full access role could lock everyone out, so it can be renamed but not deleted. */
    public function delete(User $user, Role $role): bool
    {
        return $this->update($user, $role) && ! $role->full_access;
    }

    /** Whether the user may give this role to someone. */
    public function assign(User $user, Role $role): bool
    {
        return $role->full_access ? $user->hasFullAccess() : $user->holdsPermissions($role->permissions);
    }
}
