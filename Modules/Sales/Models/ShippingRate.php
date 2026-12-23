<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'price', 'free_from', 'delivery_estimate'])]
class ShippingRate extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'free_from' => 'decimal:2'];
    }
}
