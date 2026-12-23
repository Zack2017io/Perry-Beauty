<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Models\ProductVariant;

#[Fillable(['product_variant_id', 'product_name', 'variant_title', 'sku', 'price', 'base_price', 'quantity', 'total', 'discount', 'stock_taken', 'is_gift_card'])]
class OrderItem extends Model
{
    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'base_price' => 'decimal:2', 'total' => 'decimal:2', 'discount' => 'decimal:2', 'stock_taken' => 'array', 'is_gift_card' => 'boolean'];
    }
}
