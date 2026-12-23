<?php

namespace Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Roles exist only as records. Code must check permissions, never a role's name.
 */
#[Fillable(['name', 'permissions'])]
class Role extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['permissions' => '[]', 'full_access' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['permissions' => 'array', 'full_access' => 'boolean'];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
