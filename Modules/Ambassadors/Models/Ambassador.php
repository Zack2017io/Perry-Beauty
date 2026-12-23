<?php

namespace Modules\Ambassadors\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Ambassadors\Enums\AmbassadorStatus;
use Modules\Customers\Models\Customer;
use Modules\Sales\Models\Discount;

#[Fillable(['customer_id', 'status', 'profiles', 'about', 'code', 'discount_id', 'commission_percentage', 'payout_details'])]
#[Hidden(['payout_details'])]
class Ambassador extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => AmbassadorStatus::class, 'commission_percentage' => 'decimal:2', 'payout_details' => 'encrypted'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Discount, $this> */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    /** @return HasMany<CommissionEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    /** @return HasMany<Payout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }
}
