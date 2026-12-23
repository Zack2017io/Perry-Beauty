<?php

namespace Modules\Core\Contracts;

use App\Models\User;

/**
 * Something a module shows on the admin home page. Tag implementations with "admin.alerts".
 */
interface AdminAlert
{
    /** @return array{message: string, href: string}|null */
    public function for(User $user): ?array;
}
