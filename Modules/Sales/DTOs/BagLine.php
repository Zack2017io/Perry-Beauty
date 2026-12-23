<?php

namespace Modules\Sales\DTOs;

use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Support\Money;

final readonly class BagLine
{
    public function __construct(
        public ProductVariant $variant,
        public int $quantity,
        public ?string $problem,
    ) {}

    public function totalCents(): int
    {
        return Money::cents((string) $this->variant->price) * $this->quantity;
    }
}
