<?php

namespace Modules\Core\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Modules\Core\Services\Notify;

/**
 * Lets a colleague who lost their phone set up two-factor authentication again.
 */
class UserTwoFactorController
{
    public function __invoke(User $user, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        $disable($user);

        Notify::success("{$user->name} will set up two-factor authentication again at next sign-in.");

        return to_route('admin.users.edit', $user);
    }
}
