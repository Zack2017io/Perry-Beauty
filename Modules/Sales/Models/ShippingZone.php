<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'countries'])]
class ShippingZone extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['countries' => 'array'];
    }

    /** @return HasMany<ShippingRate, $this> */
    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class)->orderBy('price')->orderBy('id');
    }
}
