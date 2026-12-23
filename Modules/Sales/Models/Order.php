<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Sales\Enums\OrderStatus;

/**
 * Its id is the order number customers see.
 */
#[Fillable([
    'token', 'customer_id', 'status', 'email', 'address', 'currency', 'subtotal',
    'shipping_name', 'shipping_price', 'total', 'tracking_number', 'tracking_url',
    'cart_id', 'payment_session_id', 'payment_id', 'refunded_total', 'tax_total', 'discount_id', 'discount_name', 'discount_total',
    'base_currency', 'exchange_rate',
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
            'exchange_rate' => 'decimal:10',
        ];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }
}
