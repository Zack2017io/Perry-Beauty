<?php

namespace Modules\Sales\Services;

use Modules\Core\Support\Money;
use Modules\Payments\Services\PaymentSettings;
use Modules\Payments\Services\StripeGateway;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;

/**
 * Sales tax for orders that a gift card pays for. Stripe's payment page would charge tax only on the
 * rest, but tax is due on everything, so we ask for the tax first and report it ourselves.
 */
class OrderTaxes
{
    /** Stripe forgets a calculation after 90 days. */
    private const DAYS_TO_RECORD = 89;

    public function __construct(
        private readonly OrderLines $lines,
        private readonly PaymentSettings $settings,
        private readonly StripeGateway $stripe,
    ) {}

    public function add(Order $order): void
    {
        if (! $this->settings->collectsTax()) {
            return;
        }

        $tax = $this->stripe->calculateTax($order->currency, $this->lines->for($order), $order->address);
        $order->update([
            'tax_calculation_id' => $tax['id'],
            'tax_total' => Money::amount($tax['cents']),
            'total' => Money::amount(Money::cents($order->total) + $tax['cents']),
        ]);
    }

    /** Puts the tax of a paid order in the store's tax reports. */
    public function record(Order $order): void
    {
        if ($order->tax_calculation_id && ! $order->tax_transaction_id) {
            $order->update(['tax_transaction_id' => $this->stripe->recordTax($order->tax_calculation_id, $order->token)]);
        }
    }

    /** Run by the scheduler, for when Stripe did not answer the first time. */
    public function recordMissing(): void
    {
        Order::query()->whereNotNull('tax_calculation_id')->whereNull('tax_transaction_id')
            ->where('status', '!=', OrderStatus::Unpaid)->where('created_at', '>', now()->subDays(self::DAYS_TO_RECORD))
            ->lazyById(100)->each(fn (Order $order) => rescue(fn () => $this->record($order)));
    }

    /** Takes a refund of this many cents, tax included, out of the reports. */
    public function reverse(Order $order, int $cents): void
    {
        if ($order->tax_calculation_id && $cents > 0) {
            $this->record($order);
            $this->stripe->reverseTax($order->tax_transaction_id, $cents, "{$order->token}-refund-{$order->refunded_total}");
        }
    }
}
