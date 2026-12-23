<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Support\Money;
use Modules\Inventory\Services\StockService;
use Modules\Payments\DTOs\Payment;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Events\OrderChanged;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\CartItem;
use Modules\Sales\Models\GiftCard;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Notifications\OrderUpdate;

class OrderService
{
    public function __construct(
        private readonly GiftCardPayments $giftCardPayments,
        private readonly GiftCards $giftCards,
        private readonly OrderRefunds $refunds,
        private readonly OrderTaxes $taxes,
        private readonly StockService $stock,
    ) {}

    /** Several requests can learn of the same payment. Only the first one counts. */
    public function confirmPaid(Order $order, Payment $payment): void
    {
        $isConfirmed = DB::transaction(function () use ($order, $payment): bool {
            if (! $this->lockUnpaid($order)) {
                return false;
            }

            $order->update([
                'status' => $order->hasOnlyGiftCards() ? OrderStatus::Delivered : OrderStatus::Placed,
                'payment_id' => $payment->id,
                'tax_total' => Money::amount(Money::cents((string) $order->tax_total) + $payment->taxCents),
                'total' => Money::amount(Money::cents($order->total) + $payment->taxCents),
            ]);
            Cart::query()->whereKey($order->cart_id)->update(['discount_code' => null, 'gift_card_id' => null]);
            CartItem::query()->where('cart_id', $order->cart_id)->whereIn('product_variant_id', $order->items->pluck('product_variant_id'))->delete();
            $this->giftCards->issueFor($order);

            return true;
        });

        if ($isConfirmed) {
            // If Stripe does not answer, the scheduler tries again.
            rescue(fn () => $this->taxes->record($order));
            Notification::route('mail', $order->email)->notify(new OrderUpdate($order));
            $this->giftCards->send(GiftCard::query()->where('order_id', $order->id)->get());
        }
    }

    /** Frees the items of an order that can no longer be paid, and removes it. */
    public function discardUnpaid(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            if ($this->lockUnpaid($order)) {
                $this->returnStock($order, 'not paid');
                $this->giftCardPayments->giveBack($order);
                $order->delete();
            }
        });
    }

    /** @param  array{tracking_number?: ?string, tracking_url?: ?string}  $tracking */
    public function changeStatus(Order $order, OrderStatus $status, array $tracking = []): void
    {
        DB::transaction(function () use ($order, $status, $tracking): void {
            // Reads the order again under a lock, so it cannot be shipped and cancelled at once.
            $order->setRawAttributes(Order::query()->lockForUpdate()->findOrFail($order->id)->getAttributes(), true);
            $before = $order->status;

            if (! in_array($status, $before->next(), true)) {
                throw ValidationException::withMessages(['status' => "This order is already {$before->value}."]);
            }

            $order->update([...$tracking, 'status' => $status]);

            if ($status === OrderStatus::Cancelled) {
                $this->returnStock($order, 'cancelled');
            }

            AuditEvent::record('order.updated', $order, ['before' => ['status' => $before], 'after' => ['status' => $status, ...$tracking]]);

            // Last, because a refund cannot be undone if something above fails.
            if ($status === OrderStatus::Cancelled && $order->isPaid()) {
                $this->refunds->refund($order);
            }

            OrderChanged::dispatch($order);
        });

        Notification::route('mail', $order->email)->notify(new OrderUpdate($order));
    }

    /** Reads the order again under a lock. False if another request has already dealt with it. */
    private function lockUnpaid(Order $order): bool
    {
        $current = Order::query()->lockForUpdate()->find($order->id);

        if ($current) {
            $order->setRawAttributes($current->getAttributes(), true);
        }

        return $current?->status === OrderStatus::Unpaid;
    }

    private function returnStock(Order $order, string $why): void
    {
        $order->items->sortBy('product_variant_id')->each(
            fn (OrderItem $item) => $this->stock->putBack($item->product_variant_id, $item->stock_taken, "Order {$order->id} {$why}"),
        );
    }
}
