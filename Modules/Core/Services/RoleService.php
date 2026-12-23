<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\DTOs\RoleData;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Role;

class RoleService
{
    public function save(Role $role, RoleData $data): void
    {
        DB::transaction(function () use ($role, $data): void {
            $before = $role->exists ? $role->only(['name', 'permissions']) : null;

            $role->fill([
                'name' => $data->name,
                // Full access already covers every permission.
                'permissions' => $role->full_access ? [] : $data->permissions,
            ])->save();

            AuditEvent::record($before ? 'role.updated' : 'role.created', $role, array_filter([
                'before' => $before,
                'after' => $role->only(['name', 'permissions']),
            ]));
        });
    }

    public function delete(Role $role): void
    {
        DB::transaction(function () use ($role): void {
            $role->delete();

            AuditEvent::record('role.deleted', $role, ['before' => $role->only(['name', 'permissions'])]);
        });
    }
}
