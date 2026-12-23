<?php

namespace Modules\Groups\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * What a group gets on one product when that differs from the rest.
 */
#[Fillable(['product_id', 'tiers', 'minimum_quantity', 'prices'])]
class GroupProduct extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tiers' => 'array', 'prices' => 'array'];
    }
}
