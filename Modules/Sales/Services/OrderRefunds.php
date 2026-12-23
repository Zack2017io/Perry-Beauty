<?php

namespace Modules\Sales\Services;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Support\Money;
use Modules\Payments\Services\StripeGateway;
use Modules\Sales\Models\Order;
use RuntimeException;

class OrderRefunds
{
    public function __construct(private readonly StripeGateway $stripe) {}

    /** Sends money back to the customer: this many cents, or all that is left. */
    public function refund(Order $order, ?int $cents = null): void
    {
        DB::transaction(function () use ($order, $cents): void {
            // One refund at a time, so two people cannot each send the rest.
            Order::query()->whereKey($order->id)->lockForUpdate()->first();

            try {
                $refunded = $this->send($order, $cents);
            } catch (HttpClientException|RuntimeException $error) {
                report($error);

                throw ValidationException::withMessages(['refund' => 'Stripe did not confirm the refund. Please try again: a refund is never sent twice.']);
            }

            $before = $order->refunded_total;
            $order->update(['refunded_total' => Money::amount($refunded)]);

            AuditEvent::record('order.refunded', $order, ['before' => ['refunded_total' => $before], 'after' => ['refunded_total' => $order->refunded_total]]);
        });
    }

    /** @return int All cents refunded so far. */
    private function send(Order $order, ?int $cents): int
    {
        $refunded = $this->stripe->refundedCents($order->payment_id);
        $left = Money::cents($order->total) - $refunded;
        $cents ??= $left;

        if ($cents > $left) {
            throw ValidationException::withMessages(['refund' => 'You can refund up to '.Money::amount($left).'.']);
        }

        if ($cents > 0) {
            // The same refund tried again has the same reference, and Stripe sends it once.
            $this->stripe->refund($order->payment_id, $cents, "{$order->token}-{$refunded}-{$cents}");
        }

        return $refunded + $cents;
    }
}
