<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Money a shopper can spend with a code. Anyone who knows the code can, so it is never shown in the admin.
 */
#[Fillable(['code', 'code_hash', 'last_four', 'currency', 'initial_value', 'balance', 'email', 'order_id', 'is_active', 'expires_on'])]
#[Hidden(['code', 'code_hash'])]
class GiftCard extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'code' => 'encrypted',
            'initial_value' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
            'expires_on' => 'date:Y-m-d',
        ];
    }

    /** @return HasMany<Order, $this> Orders it paid for, also while they are being paid. */
    public function payments(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** A day later than its last day, so it works until that day is over in every time zone. */
    public function isExpired(): bool
    {
        return $this->expires_on?->addDay()->endOfDay()->isPast() ?? false;
    }
}
