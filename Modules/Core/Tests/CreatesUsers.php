<?php

namespace Modules\Core\Tests;

use App\Models\User;
use Modules\Core\Models\Role;

/**
 * Users who can open the admin, for any module's tests.
 */
trait CreatesUsers
{
    private function fullAccessUser(): User
    {
        return $this->userWithRole($this->fullAccessRole());
    }

    private function userWith(\BackedEnum ...$permissions): User
    {
        return $this->userWithRole($this->role(...$permissions));
    }

    private function userWithRole(Role $role): User
    {
        $user = User::factory()->withTwoFactor()->create();
        $user->roles()->attach($role);

        return $user;
    }

    private function role(\BackedEnum ...$permissions): Role
    {
        return Role::query()->create(['name' => fake()->unique()->uuid(), 'permissions' => array_column($permissions, 'value')]);
    }

    private function fullAccessRole(): Role
    {
        return Role::query()->where('full_access', true)->firstOr(
            fn () => Role::query()->forceCreate(['name' => 'Anything', 'full_access' => true]),
        );
    }
}
