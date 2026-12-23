<?php

namespace Modules\Payments\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Core\Services\StoreSettings;
use Modules\Payments\DTOs\Payment;
use Modules\Payments\DTOs\PaymentRequest;
use Modules\Payments\Enums\PaymentState;
use Modules\Payments\Exceptions\UnknownTaxLocation;
use RuntimeException;

/**
 * The only class that talks to Stripe. Customers pay on Stripe's own page, so card details never
 * reach this server. Which ways to pay are offered is chosen in the Stripe dashboard.
 */
class StripeGateway
{
    private const URL = 'https://api.stripe.com/v1/';

    private const VERSION = '2026-12-16.endive';

    /** Stripe's code for delivery. Products use the default code of the store's Stripe account. */
    public const DELIVERY_TAX_CODE = 'txcd_92010001';

    /** Not taxed when bought, only when spent. */
    public const GIFT_CARD_TAX_CODE = 'txcd_10502000';

    public function __construct(
        private readonly PaymentSettings $settings,
        private readonly StoreSettings $store,
    ) {}

    /** Whether Stripe lets this key do what a store needs first: open payment pages. */
    public function accepts(string $key): bool
    {
        return $this->client($key)->get('checkout/sessions', ['limit' => 1])->successful();
    }

    /** Whether the store has finished setting up Stripe Tax. */
    public function isTaxReady(string $key): bool
    {
        return $this->client($key)->get('tax/settings')->throw()['status'] === 'active';
    }

    /** @return array{id: string, url: string} The payment page to send the customer to. */
    public function start(PaymentRequest $payment): array
    {
        $collectsTax = $this->settings->collectsTax() && ! $payment->hasTax;

        $session = $this->client()->withHeader('Idempotency-Key', "start-{$payment->reference}")->post('checkout/sessions', [
            'mode' => 'payment',
            'client_reference_id' => $payment->reference,
            ...$collectsTax ? ['customer' => $this->createCustomer($payment), 'automatic_tax' => ['enabled' => 'true']] : ['customer_email' => $payment->email],
            'line_items' => array_map(fn (array $line): array => [
                'quantity' => $line['quantity'],
                'price_data' => [
                    'currency' => strtolower($payment->currency),
                    'unit_amount' => $line['cents'],
                    'tax_behavior' => 'exclusive',
                    'product_data' => ['name' => $line['name'], ...isset($line['taxCode']) ? ['tax_code' => $line['taxCode']] : []],
                ],
            ], $payment->lines),
            'payment_intent_data' => ['shipping' => $this->shipping($payment->address), 'metadata' => $payment->metadata],
            // The shopper already chose a currency in the shop. Text, because forms send false as 0.
            'adaptive_pricing' => ['enabled' => 'false'],
            'success_url' => $payment->doneUrl,
            'cancel_url' => $payment->backUrl,
            'expires_at' => now()->addMinutes($this->store->get('minutes_to_pay'))->getTimestamp(),
        ]);

        $this->throwUnlessTaxed($session);

        return ['id' => $session['id'], 'url' => $session['url']];
    }

    public function find(string $sessionId): Payment
    {
        $response = $this->client()->get("checkout/sessions/{$sessionId}", ['expand' => ['payment_intent']]);

        return $response->notFound()
            ? new Payment(PaymentState::Unknown)
            : new Payment($this->state($response->throw()), $response['payment_intent']['id'] ?? null, $response['total_details']['amount_tax'] ?? 0);
    }

    /** Closes the payment page. Stripe refuses if it was paid just now, so call find() afterwards. */
    public function close(string $sessionId): void
    {
        $this->client()->post("checkout/sessions/{$sessionId}/expire");
    }

    /** Read from Stripe, because refunds can also be made in its dashboard. */
    public function refundedCents(string $paymentId): int
    {
        return $this->client()->get("payment_intents/{$paymentId}", ['expand' => ['latest_charge']])->throw()['latest_charge']['amount_refunded'];
    }

    public function refund(string $paymentId, int $cents, string $reference): void
    {
        $refund = $this->client()->withHeader('Idempotency-Key', "refund-{$reference}")
            ->post('refunds', ['payment_intent' => $paymentId, 'amount' => $cents])->throw();

        if (in_array($refund['status'], ['failed', 'canceled'], true)) {
            throw new RuntimeException("Stripe refund {$refund['id']} is {$refund['status']}.");
        }
    }

    /**
     * The tax on a whole order, for when the payment page does not charge all of it.
     *
     * @param  list<array{cents: int, quantity: int, taxCode?: string}>  $lines
     * @param  array<string, ?string>  $address
     * @return array{id: string, cents: int}
     */
    public function calculateTax(string $currency, array $lines, array $address): array
    {
        $charged = array_values(array_filter($lines, fn (array $line): bool => $line['cents'] > 0));

        $calculation = $this->client()->post('tax/calculations', [
            'currency' => strtolower($currency),
            'line_items' => array_map(fn (array $line, int $index): array => [
                'amount' => $line['cents'] * $line['quantity'],
                'quantity' => $line['quantity'],
                'reference' => "line-{$index}",
                'tax_behavior' => 'exclusive',
                ...isset($line['taxCode']) ? ['tax_code' => $line['taxCode']] : [],
            ], $charged, array_keys($charged)),
            'customer_details' => ['address' => $this->shipping($address)['address'], 'address_source' => 'shipping'],
        ]);
        $this->throwUnlessTaxed($calculation);

        return ['id' => $calculation['id'], 'cents' => $calculation['tax_amount_exclusive']];
    }

    /** @return string What reverseTax() needs. */
    public function recordTax(string $calculationId, string $reference): string
    {
        return $this->client()->withHeader('Idempotency-Key', "tax-{$reference}")
            ->post('tax/transactions/create_from_calculation', ['calculation' => $calculationId, 'reference' => $reference])->throw()['id'];
    }

    public function reverseTax(string $transactionId, int $cents, string $reference): void
    {
        $this->client()->withHeader('Idempotency-Key', "tax-{$reference}")->post('tax/transactions/create_reversal', [
            'mode' => 'partial',
            'original_transaction' => $transactionId,
            'reference' => $reference,
            'flat_amount' => -$cents,
        ])->throw();
    }

    private function throwUnlessTaxed(Response $response): void
    {
        if ($response->json('error.code') === 'customer_tax_location_invalid') {
            throw new UnknownTaxLocation;
        }

        $response->throw();
    }

    /** Stripe works tax out from the address of a customer it knows. */
    private function createCustomer(PaymentRequest $payment): string
    {
        return $this->client()->withHeader('Idempotency-Key', "customer-{$payment->reference}")
            ->post('customers', ['email' => $payment->email, 'shipping' => $this->shipping($payment->address)])->throw()['id'];
    }

    private function state(Response $session): PaymentState
    {
        return match (true) {
            $session['payment_status'] === 'paid' => PaymentState::Paid,
            $session['status'] === 'open' => PaymentState::Open,
            $session['status'] === 'expired',
            in_array($session['payment_intent']['status'] ?? null, ['requires_payment_method', 'canceled'], true) => PaymentState::Failed,
            default => PaymentState::Processing,
        };
    }

    /**
     * @param  array<string, ?string>  $address
     * @return array<string, mixed> Helps Stripe spot fraud, and pay-later services ask for it.
     */
    private function shipping(array $address): array
    {
        return [
            'name' => $address['name'],
            'address' => array_filter([
                'line1' => $address['line1'],
                'line2' => $address['line2'] ?? null,
                'city' => $address['city'],
                'state' => $address['region'] ?? null,
                'postal_code' => $address['postal_code'] ?? null,
                'country' => $address['country'],
            ]),
        ];
    }

    private function client(?string $key = null): PendingRequest
    {
        return Http::baseUrl(self::URL)->asForm()->connectTimeout(5)->timeout(15)
            ->withToken($key ?? $this->settings->secretKey() ?? throw new RuntimeException('There is no Stripe key.'))
            ->withHeader('Stripe-Version', self::VERSION);
    }
}
