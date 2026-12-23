<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Sales\Enums\DiscountKind;
use Modules\Sales\Enums\OrderStatus;

#[Fillable([
    'name', 'code', 'kind', 'value', 'product_ids', 'collection_ids', 'minimum_subtotal', 'minimum_quantity',
    'usage_limit', 'once_per_customer', 'is_active', 'starts_at', 'ends_at', 'customer_id',
])]
class Discount extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => DiscountKind::class,
            'value' => 'decimal:2',
            'product_ids' => 'array',
            'collection_ids' => 'array',
            'minimum_subtotal' => 'decimal:2',
            'once_per_customer' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** @return HasMany<Order, $this> Orders that use it, also while they are being paid. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->where('status', '!=', OrderStatus::Cancelled);
    }
}
