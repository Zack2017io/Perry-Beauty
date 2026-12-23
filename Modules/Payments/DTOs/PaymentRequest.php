<?php

namespace Modules\Payments\DTOs;

final readonly class PaymentRequest
{
    /**
     * @param  string  $reference  Unique for this payment, so sending it twice never charges twice.
     * @param  list<array{name: string, cents: int, quantity: int, taxCode?: string}>  $lines
     * @param  array<string, ?string>  $address
     * @param  array<string, string|int>  $metadata  Shown with the payment in Stripe, to look it up later.
     * @param  bool  $hasTax  The lines already include sales tax, so none is added.
     */
    public function __construct(
        public string $reference,
        public string $email,
        public string $currency,
        public array $lines,
        public array $address,
        public string $doneUrl,
        public string $backUrl,
        public array $metadata,
        public bool $hasTax = false,
    ) {}
}
