<?php

namespace Modules\Support\Enums;

enum SupportPermission: string
{
    case ViewTickets = 'support::tickets::view';
    case ManageTickets = 'support::tickets::manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewTickets => 'View and export support tickets',
            self::ManageTickets => 'Answer, assign and resolve support tickets',
        };
    }
}
