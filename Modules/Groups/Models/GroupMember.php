<?php

namespace Modules\Groups\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Customers\Models\Customer;

/**
 * A customer who applied to a group, or is in it.
 */
#[Fillable(['customer_id', 'customer_group_id', 'status', 'answers'])]
class GroupMember extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => ApplicationStatus::class, 'answers' => 'array'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<CustomerGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }
}
