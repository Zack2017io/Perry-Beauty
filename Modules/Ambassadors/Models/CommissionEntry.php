<?php

namespace Modules\Ambassadors\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ambassadors\Services\AmbassadorProgram;

/**
 * Commission an ambassador got, or lost to a refund.
 */
#[Fillable(['ambassador_id', 'referral_id', 'amount', 'currency', 'payout_id'])]
class CommissionEntry extends Model
{
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    /** @return BelongsTo<Referral, $this> */
    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    /**
     * shortcut: only the store's present currency, pay out what is owed before changing that currency
     *
     * @param  Builder<self>  $query
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->whereNull('payout_id')->where('currency', app(AmbassadorProgram::class)->currency());
    }

    /**
     * What can be paid out today. A refund counts at once, the rest after the waiting time.
     *
     * @param  Builder<self>  $query
     */
    public function scopePayable(Builder $query): void
    {
        $query->unpaid()->where(fn (Builder $entries) => $entries
            ->where('amount', '<', 0)
            ->orWhere('created_at', '<=', now()->subDays(app(AmbassadorProgram::class)->daysToWait())));
    }
}
