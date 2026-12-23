<?php

namespace Modules\Sales\Services;

use Modules\Core\Support\Money;
use Modules\Payments\DTOs\PaymentRequest;
use Modules\Payments\Enums\PaymentState;
use Modules\Payments\Services\StripeGateway;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\OrderItem;

/**
 * Takes an order from unpaid to paid, or removes it. What happened is always asked from Stripe,
 * never taken from the browser.
 */
class OrderPayments
{
    /** An unpaid order without a payment page is this old only if the server stopped halfway. */
    private const MINUTES_TO_START = 5;

    public function __construct(
        private readonly OrderService $orders,
        private readonly StripeGateway $stripe,
    ) {}

    /** @return string The payment page to send the customer to. */
    public function start(Order $order): string
    {
        $page = $this->stripe->start(new PaymentRequest(
            reference: $order->token,
            email: $order->email,
            currency: $order->currency,
            lines: $this->lines($order),
            address: $order->address,
            doneUrl: route('shop.order', $order->token),
            backUrl: route('shop.checkout'),
            metadata: ['order' => $order->id, 'base_currency' => $order->base_currency, 'exchange_rate' => $order->exchange_rate],
        ));

        $order->update(['payment_session_id' => $page['id']]);

        return $page['url'];
    }

    /** Brings an unpaid order in line with Stripe. The order is gone afterwards if it can no longer be paid. */
    public function sync(Order $order): void
    {
        if ($order->status !== OrderStatus::Unpaid || ! $order->payment_session_id) {
            return;
        }

        $payment = $this->stripe->find($order->payment_session_id);

        match (true) {
            $payment->state === PaymentState::Paid => $this->orders->confirmPaid($order, $payment),
            $payment->state === PaymentState::Failed,
            $payment->state === PaymentState::Unknown && $order->created_at->isBefore(now()->subDay()) => $this->orders->discardUnpaid($order),
            default => null,
        };
    }

    /**
     * For a shopper who came back from the payment page. Frees the items, unless they did pay.
     *
     * @return Order|null The order they left, which is placed if it was paid after all.
     */
    public function leave(?Cart $cart): ?Order
    {
        $order = $cart ? Order::query()->where(['cart_id' => $cart->id, 'status' => OrderStatus::Unpaid])->whereNotNull('payment_session_id')->first() : null;

        // If Stripe does not answer, the order stays and the scheduler tries again.
        rescue(fn () => $order && $this->closeAndSync($order));

        return $order;
    }

    /** Run by the scheduler, for customers who closed the browser after paying or without paying. */
    public function syncAll(): void
    {
        foreach (Order::query()->where('status', OrderStatus::Unpaid)->lazyById(100) as $order) {
            rescue(fn () => $order->payment_session_id || $order->created_at->isAfter(now()->subMinutes(self::MINUTES_TO_START))
                ? $this->sync($order)
                : $this->orders->discardUnpaid($order));
        }
    }

    private function closeAndSync(Order $order): void
    {
        if ($this->stripe->find($order->payment_session_id)->state === PaymentState::Open) {
            $this->stripe->close($order->payment_session_id);
        }

        $this->sync($order);
    }

    /**
     * A discounted item is sent as one line, because its new price may not divide evenly by the quantity.
     *
     * @return array{name: string, cents: int, quantity: int}
     */
    private function line(OrderItem $item): array
    {
        $name = "{$item->product_name}, {$item->variant_title}";
        $discount = Money::cents($item->discount);

        return $discount > 0
            ? ['name' => "{$item->quantity} × {$name} (after discount)", 'cents' => Money::cents($item->total) - $discount, 'quantity' => 1]
            : ['name' => $name, 'cents' => Money::cents($item->price), 'quantity' => $item->quantity];
    }

    /** @return list<array{name: string, cents: int, quantity: int, isDelivery?: bool}> */
    private function lines(Order $order): array
    {
        $lines = $order->items->map($this->line(...))->all();

        $shipping = Money::cents($order->shipping_price);

        return $shipping > 0 ? [...$lines, ['name' => "Delivery: {$order->shipping_name}", 'cents' => $shipping, 'quantity' => 1, 'isDelivery' => true]] : $lines;
    }
}
