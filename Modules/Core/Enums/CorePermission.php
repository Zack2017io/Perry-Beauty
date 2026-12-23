<?php

namespace Modules\Core\Enums;

enum CorePermission: string
{
    case ViewUsers = 'core::users::view';
    case ManageUsers = 'core::users::manage';
    case ManageRoles = 'core::roles::manage';
    case ViewAuditLog = 'core::audit::view';
    case ManageSettings = 'core::settings::manage';
    case ManageMessages = 'core::messages::manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewUsers => 'View users',
            self::ManageUsers => 'Add and edit users',
            self::ManageRoles => 'Manage roles',
            self::ViewAuditLog => 'View the audit log',
            self::ManageSettings => 'Change store settings',
            self::ManageMessages => 'Change the messages customers get',
        };
    }
}
