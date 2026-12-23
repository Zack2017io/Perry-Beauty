<?php

namespace Modules\Sales\DTOs;

final readonly class BagDiscount
{
    /** @param  string|null  $problem  Why the code the shopper typed is not used. */
    public function __construct(
        public ?AppliedDiscount $applied,
        public ?string $code,
        public ?string $problem,
    ) {}

    public function cents(): int
    {
        return $this->applied?->cents() ?? 0;
    }

    public function freesDelivery(): bool
    {
        return $this->applied?->freesDelivery() ?? false;
    }
}
