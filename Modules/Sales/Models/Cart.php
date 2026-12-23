<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Services\StoreSettings;

/**
 * A shopper's bag.
 */
#[Fillable(['token', 'discount_code', 'gift_card_id'])]
class Cart extends Model
{
    use MassPrunable;

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }

    /** @return BelongsTo<GiftCard, $this> */
    public function giftCard(): BelongsTo
    {
        return $this->belongsTo(GiftCard::class);
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->where('updated_at', '<', now()->subDays(app(StoreSettings::class)->get('bag_days')));
    }
}
