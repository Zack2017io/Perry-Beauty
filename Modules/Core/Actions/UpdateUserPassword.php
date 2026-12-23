<?php

namespace Modules\Core\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;
use Modules\Core\Models\AuditEvent;

class UpdateUserPassword implements UpdatesUserPasswords
{
    /** @param  array<string, string>  $input */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ])->validate();

        $user->update(['password' => $input['password']]);

        AuditEvent::record('auth.password_changed', $user);
    }
}
