<?php

namespace Modules\Groups\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Models\HasSlug;

/**
 * Customers with their own prices, such as salons or resellers.
 */
#[Fillable(['name', 'intro', 'is_open', 'questions', 'tiers', 'minimum_quantity', 'minimum_subtotal', 'allows_discounts'])]
class CustomerGroup extends Model
{
    use HasSlug;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_open' => 'boolean', 'questions' => 'array', 'tiers' => 'array', 'minimum_subtotal' => 'decimal:2', 'allows_discounts' => 'boolean'];
    }

    /** @return HasMany<GroupProduct, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(GroupProduct::class);
    }

    /** @return HasMany<GroupMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }
}
