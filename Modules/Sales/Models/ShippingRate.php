<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'price', 'free_from', 'delivery_estimate', 'prices', 'free_from_prices'])]
class ShippingRate extends Model
{
    /** For an order of only gift cards. It is never saved. */
    public static function byEmail(): self
    {
        return new self(['name' => 'By email', 'price' => '0', 'prices' => [], 'free_from_prices' => []]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'free_from' => 'decimal:2', 'prices' => 'array', 'free_from_prices' => 'array'];
    }
}
