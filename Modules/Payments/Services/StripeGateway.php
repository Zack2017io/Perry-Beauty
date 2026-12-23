<?php

namespace Modules\Payments\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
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

    /** Stripe's shortest is 30, and items stay reserved this long. */
    private const MINUTES_TO_PAY = 35;

    /** Stripe's code for delivery. Products use the default code of the store's Stripe account. */
    private const DELIVERY_TAX_CODE = 'txcd_92010001';

    public function __construct(private readonly PaymentSettings $settings) {}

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
        $collectsTax = $this->settings->collectsTax();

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
                    'product_data' => ['name' => $line['name'], ...($line['isDelivery'] ?? false) ? ['tax_code' => self::DELIVERY_TAX_CODE] : []],
                ],
            ], $payment->lines),
            'payment_intent_data' => ['shipping' => $this->shipping($payment->address), 'metadata' => $payment->metadata],
            // The shopper already chose a currency in the shop. Text, because forms send false as 0.
            'adaptive_pricing' => ['enabled' => 'false'],
            'success_url' => $payment->doneUrl,
            'cancel_url' => $payment->backUrl,
            'expires_at' => now()->addMinutes(self::MINUTES_TO_PAY)->getTimestamp(),
        ]);

        if ($session->json('error.code') === 'customer_tax_location_invalid') {
            throw new UnknownTaxLocation;
        }

        $session->throw();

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
