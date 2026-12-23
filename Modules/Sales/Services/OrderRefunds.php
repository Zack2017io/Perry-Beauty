<?php

namespace Modules\Sales\Services;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Support\Money;
use Modules\Payments\Services\StripeGateway;
use Modules\Sales\Events\OrderChanged;
use Modules\Sales\Models\Order;
use RuntimeException;

class OrderRefunds
{
    public function __construct(
        private readonly GiftCardPayments $giftCardPayments,
        private readonly GiftCards $giftCards,
        private readonly OrderTaxes $taxes,
        private readonly StripeGateway $stripe,
    ) {}

    /** Sends money back to the customer: this many cents, or all that is left. */
    public function refund(Order $order, ?int $cents = null): void
    {
        DB::transaction(function () use ($order, $cents): void {
            // One refund at a time, so two people cannot each send the rest.
            $order->setRawAttributes(Order::query()->lockForUpdate()->findOrFail($order->id)->getAttributes(), true);

            try {
                $refunded = $this->send($order, $cents);
            } catch (HttpClientException|RuntimeException $error) {
                report($error);

                throw ValidationException::withMessages(['refund' => 'Stripe did not confirm the refund. Please try again: a refund is never sent twice.']);
            }

            $before = $order->refunded_total;
            $order->update(['refunded_total' => Money::amount($refunded)]);

            AuditEvent::record('order.refunded', $order, ['before' => ['refunded_total' => $before], 'after' => ['refunded_total' => $order->refunded_total]]);

            // The money is on its way, so a report that fails must not undo this.
            rescue(fn () => $this->taxes->reverse($order, $refunded - Money::cents($before)));
            OrderChanged::dispatch($order);
        });
    }

    /**
     * Stripe's part goes back first, and what the gift card paid goes back on the card.
     *
     * @return int All cents refunded so far.
     */
    private function send(Order $order, ?int $cents): int
    {
        $byStripe = $order->payment_id ? $this->stripe->refundedCents($order->payment_id) : 0;
        $refunded = $byStripe + Money::cents($order->gift_card_refunded);
        $left = Money::cents($order->total) - $refunded;
        $cents ??= $left;

        if ($cents > $left) {
            throw ValidationException::withMessages(['refund' => 'You can refund up to '.Money::amount($left).'.']);
        }

        if ($cents === $left) {
            $this->giftCards->switchOffFor($order);
        }

        $toStripe = min($cents, $order->dueCents() - $byStripe);
        $this->giftCardPayments->refund($order, $cents - $toStripe);

        if ($toStripe > 0) {
            // Last, because it cannot be undone. The same refund tried again has the same reference, and Stripe sends it once.
            $this->stripe->refund($order->payment_id, $toStripe, "{$order->token}-{$byStripe}-{$toStripe}");
        }

        return $refunded + $cents;
    }
}
