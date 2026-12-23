<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Support\Money;
use Modules\Inventory\Services\StockService;
use Modules\Sales\DTOs\BagLine;
use Modules\Sales\DTOs\CheckoutData;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingRate;
use Modules\Sales\Notifications\OrderUpdate;
use Modules\Storefront\Services\Availability;

/**
 * Turns the bag into an order. Prices always come from the database, never from the browser.
 */
class CheckoutService
{
    public function __construct(
        private readonly Availability $availability,
        private readonly Bag $bag,
        private readonly ShippingService $shipping,
        private readonly StockService $stock,
        private readonly StoreSettings $settings,
    ) {}

    public function placeOrder(CheckoutData $data): Order
    {
        $order = DB::transaction(function () use ($data): Order {
            $this->bag->lock();
            $lines = $this->readyLines();
            $rate = $this->shipping->findRate($data->shippingRateId, $data->address['country'])
                ?? throw ValidationException::withMessages(['shipping_rate_id' => 'Choose how you want your order delivered.']);

            $order = $this->createOrder($data, $lines, $rate);
            $this->addItems($order, $lines);
            $this->bag->empty();

            return $order;
        });

        Notification::route('mail', $order->email)->notify(new OrderUpdate($order));

        return $order;
    }

    /** @return Collection<int, BagLine> */
    private function readyLines(): Collection
    {
        $lines = $this->bag->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['bag' => 'Your bag is empty.']);
        }

        if ($lines->whereNotNull('problem')->isNotEmpty()) {
            throw ValidationException::withMessages(['bag' => 'Something in your bag is no longer available. Please check your bag.']);
        }

        return $lines;
    }

    /** @param  Collection<int, BagLine>  $lines */
    private function createOrder(CheckoutData $data, Collection $lines, ShippingRate $rate): Order
    {
        $subtotal = $lines->sum(fn (BagLine $line): int => $line->totalCents());
        $shipping = $rate->centsFor($subtotal);

        if ($subtotal + $shipping !== Money::cents($data->expectedTotal)) {
            throw ValidationException::withMessages(['bag' => 'A price changed while you were here. Please check the new total, then order again.']);
        }

        return Order::query()->create([
            'token' => Str::random(40),
            'customer_id' => $data->customerId,
            'status' => OrderStatus::Placed,
            'email' => $data->email,
            'address' => $data->address,
            'currency' => $this->settings->get('default_currency'),
            'subtotal' => Money::amount($subtotal),
            'shipping_name' => $rate->name,
            'shipping_price' => Money::amount($shipping),
            'total' => Money::amount($subtotal + $shipping),
        ]);
    }

    /** @param  Collection<int, BagLine>  $lines */
    private function addItems(Order $order, Collection $lines): void
    {
        foreach ($lines->sortBy('variant.id') as $line) {
            $order->items()->create([
                'product_variant_id' => $line->variant->id,
                'product_name' => $line->variant->product->name,
                'variant_title' => $line->variant->title,
                'sku' => $line->variant->sku,
                'price' => $line->variant->price,
                'quantity' => $line->quantity,
                'total' => Money::amount($line->totalCents()),
                'stock_taken' => $this->availability->isTracked()
                    ? $this->stock->take($line->variant->id, $line->quantity, "Order {$order->id}")
                    : [],
            ]);
        }
    }
}
