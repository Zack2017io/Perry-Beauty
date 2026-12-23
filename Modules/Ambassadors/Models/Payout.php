<?php

namespace Modules\Ambassadors\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Money the store has sent to an ambassador.
 */
#[Table('ambassador_payouts')]
#[Fillable(['ambassador_id', 'amount', 'currency', 'reference', 'user_id'])]
class Payout extends Model
{
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
