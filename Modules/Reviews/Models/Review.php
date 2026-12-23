<?php

namespace Modules\Reviews\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Models\Product;
use Modules\Customers\Models\Customer;
use Modules\Reviews\Enums\RejectReason;
use Modules\Reviews\Enums\ReviewStatus;

#[Fillable([
    'product_id', 'order_item_id', 'customer_id', 'name', 'rating', 'aspects', 'body', 'variant_title',
    'status', 'reject_reason', 'reply', 'replied_at',
])]
class Review extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'aspects' => 'array',
            'status' => ReviewStatus::class,
            'reject_reason' => RejectReason::class,
            'replied_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<ReviewMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(ReviewMedia::class)->orderBy('id');
    }

    /** @return BelongsToMany<Customer, $this> Customers who found it helpful. */
    public function voters(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'review_votes');
    }
}
