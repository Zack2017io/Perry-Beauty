<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_variant_id', 'product_name', 'variant_title', 'sku', 'price', 'quantity', 'total', 'stock_taken'])]
class OrderItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'total' => 'decimal:2', 'stock_taken' => 'array'];
    }
}
