<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something customers choose, such as length or shade.
 */
#[Fillable(['name', 'has_swatches', 'position'])]
class ProductOption extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['has_swatches' => 'boolean'];
    }

    /** @return HasMany<ProductOptionValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(ProductOptionValue::class)->orderBy('position');
    }
}
