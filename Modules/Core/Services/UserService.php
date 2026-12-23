<?php

namespace Modules\Core\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\Core\DTOs\UserData;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Role;

class UserService
{
    public function create(UserData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data->name,
                'email' => $data->email,
                'is_active' => $data->isActive,
                'password' => Str::password(40),
            ]);
            $user->roles()->sync($data->roleIds);

            AuditEvent::record('user.created', $user, ['after' => $this->snapshot($user)]);

            return $user;
        });
    }

    /** Creates the first user of an installation, or another one if everybody is locked out. */
    public function createWithFullAccess(string $name, string $email, string $password, string $roleName): User
    {
        return DB::transaction(function () use ($name, $email, $password, $roleName): User {
            $role = Role::query()->where('full_access', true)->first()
                ?? Role::query()->forceCreate(['name' => $roleName, 'full_access' => true]);

            $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->roles()->attach($role);

            AuditEvent::record('user.created', $user, ['after' => $this->snapshot($user), 'source' => 'console']);

            return $user;
        });
    }

    /** Emails a link for choosing a password. Returns false if it could not be sent. */
    public function invite(User $user): bool
    {
        return rescue(
            fn (): bool => Password::broker('users')->sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT,
            false,
        );
    }

    public function update(User $user, UserData $data): void
    {
        DB::transaction(function () use ($user, $data): void {
            $before = $this->snapshot($user);

            $user->update([
                'name' => $data->name,
                'email' => $data->email,
                'is_active' => $data->isActive,
            ]);
            $user->roles()->sync($data->roleIds);

            AuditEvent::record('user.updated', $user, ['before' => $before, 'after' => $this->snapshot($user)]);
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(User $user): array
    {
        return [
            ...$user->only(['name', 'email', 'is_active']),
            'roles' => $user->roles()->orderBy('name')->pluck('name')->all(),
        ];
    }
}
