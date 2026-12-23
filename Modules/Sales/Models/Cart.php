<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shopper's bag.
 */
#[Fillable(['token', 'discount_code'])]
class Cart extends Model
{
    use MassPrunable;

    public const LIFETIME_DAYS = 60;

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->where('updated_at', '<', now()->subDays(self::LIFETIME_DAYS));
    }
}
