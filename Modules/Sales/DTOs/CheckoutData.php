<?php

namespace Modules\Sales\DTOs;

final readonly class CheckoutData
{
    /** @param  array<string, ?string>  $address */
    public function __construct(
        public string $email,
        public array $address,
        public int $shippingRateId,
        public string $expectedTotal,
        public string $expectedCurrency,
        public ?int $customerId,
    ) {}
}
