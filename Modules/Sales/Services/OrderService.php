<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\AuditEvent;
use Modules\Inventory\Services\StockService;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Notifications\OrderUpdate;

class OrderService
{
    public function __construct(private readonly StockService $stock) {}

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
                $this->returnStock($order);
            }

            AuditEvent::record('order.updated', $order, ['before' => ['status' => $before], 'after' => ['status' => $status, ...$tracking]]);
        });

        if ($status !== OrderStatus::Delivered) {
            Notification::route('mail', $order->email)->notify(new OrderUpdate($order));
        }
    }

    private function returnStock(Order $order): void
    {
        $order->items->sortBy('product_variant_id')->each(
            fn (OrderItem $item) => $this->stock->putBack($item->product_variant_id, $item->stock_taken, "Order {$order->id} cancelled"),
        );
    }
}
