<?php

namespace Modules\Sales\DTOs;

use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Support\Money;

final readonly class BagLine
{
    public function __construct(
        public ProductVariant $variant,
        /** In the shopper's currency. Null when it is not for sale. */
        public ?string $price,
        public int $quantity,
        public ?string $problem,
    ) {}

    public function isGiftCard(): bool
    {
        return $this->variant->product->is_gift_card;
    }

    public function totalCents(): int
    {
        return Money::cents((string) $this->price) * $this->quantity;
    }
}
