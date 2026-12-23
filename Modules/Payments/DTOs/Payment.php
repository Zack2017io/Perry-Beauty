<?php

namespace Modules\Payments\DTOs;

use Modules\Payments\Enums\PaymentState;

final readonly class Payment
{
    /** @param  string|null  $id  What a refund needs. */
    public function __construct(
        public PaymentState $state,
        public ?string $id = null,
        public int $taxCents = 0,
    ) {}
}
