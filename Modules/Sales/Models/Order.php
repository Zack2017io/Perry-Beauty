<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Support\Money;
use Modules\Sales\Enums\OrderStatus;

/**
 * Its id is the order number customers see.
 */
#[Fillable([
    'token', 'customer_id', 'customer_group', 'status', 'email', 'address', 'currency', 'subtotal',
    'shipping_name', 'shipping_price', 'total', 'tracking_number', 'tracking_url',
    'cart_id', 'payment_session_id', 'payment_id', 'refunded_total', 'tax_total', 'discount_id', 'discount_name', 'discount_total',
    'base_currency', 'exchange_rate', 'gift_card_id', 'gift_card_total', 'gift_card_taken', 'gift_card_refunded', 'tax_calculation_id', 'tax_transaction_id',
])]
class Order extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'address' => 'array',
            'subtotal' => 'decimal:2',
            'shipping_price' => 'decimal:2',
            'total' => 'decimal:2',
            'refunded_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'gift_card_total' => 'decimal:2',
            'gift_card_taken' => 'decimal:2',
            'gift_card_refunded' => 'decimal:2',
            'exchange_rate' => 'decimal:10',
        ];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return BelongsTo<GiftCard, $this> The card that paid for it. */
    public function giftCard(): BelongsTo
    {
        return $this->belongsTo(GiftCard::class);
    }

    /** What is left for Stripe to charge. */
    public function dueCents(): int
    {
        return Money::cents($this->total) - Money::cents((string) $this->gift_card_total);
    }

    /** Whether there is money to give back. */
    public function isPaid(): bool
    {
        return $this->payment_id !== null || (float) $this->gift_card_total > 0;
    }

    public function isOnItsWay(): bool
    {
        return in_array($this->status, [OrderStatus::Shipped, OrderStatus::Delivered], true);
    }

    /** The items after discount in the store's own currency, for rewards. Gift cards count when they are spent. */
    public function baseGoodsCents(): int
    {
        $cents = $this->items->where('is_gift_card', false)->sum(fn (OrderItem $item): int => Money::cents($item->total) - Money::cents($item->discount));

        return (int) round($cents / (float) $this->exchange_rate);
    }

    /** From 1 when nothing was refunded to 0 when everything was. */
    public function keptShare(): float
    {
        $total = Money::cents($this->total);

        return $total > 0 ? ($total - Money::cents($this->refunded_total)) / $total : 1.0;
    }

    /** Then there is nothing to ship. */
    public function hasOnlyGiftCards(): bool
    {
        return $this->items->every(fn (OrderItem $item): bool => $item->is_gift_card);
    }
}
