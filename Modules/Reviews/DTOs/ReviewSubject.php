<?php

namespace Modules\Reviews\DTOs;

use Modules\Catalog\Models\Product;
use Modules\Sales\Models\OrderItem;

/**
 * What is being reviewed, by whom, and the purchase that proves it when there is one.
 */
final readonly class ReviewSubject
{
    public function __construct(
        public Product $product,
        public ?OrderItem $purchase,
        public ?int $customerId,
    ) {}
}
