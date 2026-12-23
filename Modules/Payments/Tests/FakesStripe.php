<?php

namespace Modules\Payments\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Payments\Services\PaymentSettings;

/**
 * Stands in for Stripe, for any module's tests. It remembers payment pages, payments and refunds.
 */
trait FakesStripe
{
    /** @var array<string, array<string, mixed>> */
    private array $sessions = [];

    /** @var array<string, mixed> */
    private array $customer = [];

    private int $refundedCents = 0;

    private bool $isStripeDown = false;

    private bool $isTaxReady = true;

    private int $taxCents = 0;

    /** @var array<string, array<string, mixed>> Requests to Stripe Tax, by path. */
    private array $taxRequests = [];

    private function openCheckout(): void
    {
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => $this->isStripeDown ? Http::response([], 500) : $this->answer($request));
        app(PaymentSettings::class)->save(true, 'sk_test_abcdefghijkl');
    }

    /** What the customer does on Stripe's page. */
    private function payAtStripe(string $status = 'complete', string $paymentStatus = 'paid', string $paymentState = 'succeeded'): void
    {
        $id = array_key_last($this->sessions);
        $this->sessions[$id] = [...$this->sessions[$id], 'status' => $status, 'payment_status' => $paymentStatus, 'payment_intent' => ['id' => 'pi_1', 'status' => $paymentState], 'total_details' => ['amount_tax' => $this->taxCents]];
    }

    private function answer(Request $request)
    {
        $path = trim(substr(parse_url($request->url(), PHP_URL_PATH), strlen('/v1')), '/');
        $id = explode('/', $path)[2] ?? null;

        return match (true) {
            $request->header('Authorization') !== ['Bearer sk_test_abcdefghijkl'] => Http::response([], 401),
            $path === 'tax/settings' => Http::response(['status' => $this->isTaxReady ? 'active' : 'pending']),
            str_starts_with($path, 'tax/') => $this->answerAboutTax($path, $request),
            $path === 'customers' => $this->addCustomer($request),
            $path === 'refunds' => $this->refundAtStripe((int) $request['amount']),
            str_starts_with($path, 'payment_intents/') => Http::response(['latest_charge' => ['amount_refunded' => $this->refundedCents]]),
            $path === 'checkout/sessions' && $request->method() === 'GET' => Http::response(['data' => []]),
            $path === 'checkout/sessions' => $this->openPage($request),
            ! isset($this->sessions[$id]) => Http::response([], 404),
            str_ends_with($path, '/expire') => $this->closePage($id),
            default => Http::response($this->sessions[$id]),
        };
    }

    private function addCustomer(Request $request)
    {
        $this->customer = $request->data();

        return Http::response(['id' => 'cus_1']);
    }

    private function answerAboutTax(string $path, Request $request)
    {
        $this->taxRequests[$path] = $request->data();

        return $path === 'tax/calculations' && ! isset($request['customer_details']['address']['postal_code'])
            ? Http::response(['error' => ['code' => 'customer_tax_location_invalid']], 400)
            : Http::response(['id' => "id of {$path}", 'tax_amount_exclusive' => $this->taxCents]);
    }

    private function openPage(Request $request)
    {
        // Stripe needs at least a postal code to work out tax.
        if (isset($request['automatic_tax']) && ! isset($this->customer['shipping']['address']['postal_code'])) {
            return Http::response(['error' => ['code' => 'customer_tax_location_invalid']], 400);
        }

        $id = 'cs_'.(count($this->sessions) + 1);
        $this->sessions[$id] = ['id' => $id, 'url' => "https://checkout.stripe.com/{$id}", 'status' => 'open', 'payment_status' => 'unpaid', 'payment_intent' => null, 'request' => $request->data()];

        return Http::response($this->sessions[$id]);
    }

    private function closePage(string $id)
    {
        if ($this->sessions[$id]['status'] !== 'open') {
            return Http::response([], 400);
        }

        $this->sessions[$id]['status'] = 'expired';

        return Http::response($this->sessions[$id]);
    }

    private function refundAtStripe(int $cents)
    {
        $this->refundedCents += $cents;

        return Http::response(['id' => 're_1', 'status' => 'succeeded']);
    }
}
