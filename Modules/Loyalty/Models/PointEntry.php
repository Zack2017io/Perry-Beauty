<?php

namespace Modules\Loyalty\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Loyalty\Enums\PointReason;

/**
 * Points a customer got or lost. Entries are only added, never changed.
 */
#[Fillable(['customer_id', 'points', 'reason', 'note', 'order_id', 'order_points', 'user_id'])]
class PointEntry extends Model
{
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reason' => PointReason::class];
    }
}
