<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Modules\Core\Models\Role;

/**
 * Someone who can sign in to the admin. What they can do comes only from their roles' permissions.
 */
#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasFullAccess(): bool
    {
        return $this->roles->contains(fn (Role $role): bool => $role->full_access);
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return $this->roles->pluck('permissions')->flatten()->unique()->values()->all();
    }

    /**
     * Whether this person already holds everything listed, so passing it on gives nobody extra power.
     *
     * @param  list<string>  $permissions
     */
    public function holdsPermissions(array $permissions): bool
    {
        return $this->hasFullAccess() || array_diff($permissions, $this->permissions()) === [];
    }
}
