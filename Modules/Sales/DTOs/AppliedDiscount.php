<?php

namespace Modules\Sales\DTOs;

use Modules\Sales\Enums\DiscountKind;
use Modules\Sales\Models\Discount;

final readonly class AppliedDiscount
{
    /** @param  array<int, int>  $centsByVariant  What comes off each item, in the shopper's currency. */
    public function __construct(
        public Discount $discount,
        public array $centsByVariant,
    ) {}

    public function cents(): int
    {
        return array_sum($this->centsByVariant);
    }

    public function freesDelivery(): bool
    {
        return $this->discount->kind === DiscountKind::FreeDelivery;
    }

    public function label(): string
    {
        return $this->discount->code ? "{$this->discount->name} ({$this->discount->code})" : $this->discount->name;
    }
}
