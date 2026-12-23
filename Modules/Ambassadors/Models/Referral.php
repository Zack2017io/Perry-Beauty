<?php

namespace Modules\Ambassadors\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An order that an ambassador brought in.
 */
#[Fillable(['ambassador_id', 'order_id', 'via', 'percentage', 'commission'])]
class Referral extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['percentage' => 'decimal:2', 'commission' => 'decimal:2'];
    }

    /** @return HasMany<CommissionEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }
}
