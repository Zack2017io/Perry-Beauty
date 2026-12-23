<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Support\Money;

#[Fillable(['name', 'price', 'free_from', 'delivery_estimate'])]
class ShippingRate extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'free_from' => 'decimal:2'];
    }

    public function centsFor(int $subtotalCents): int
    {
        $isFree = $this->free_from !== null && $subtotalCents >= Money::cents($this->free_from);

        return $isFree ? 0 : Money::cents($this->price);
    }
}
