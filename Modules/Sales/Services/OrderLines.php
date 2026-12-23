<?php

namespace Modules\Sales\Services;

use Modules\Core\Support\Money;
use Modules\Payments\Services\StripeGateway;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\OrderItem;

/**
 * An order as the lines Stripe charges or taxes.
 */
class OrderLines
{
    /** @return list<array{name: string, cents: int, quantity: int, taxCode?: string}> */
    public function for(Order $order): array
    {
        $lines = $order->items->map($this->line(...))->all();
        $shipping = Money::cents($order->shipping_price);

        return $shipping > 0 ? [...$lines, ['name' => "Delivery: {$order->shipping_name}", 'cents' => $shipping, 'quantity' => 1, 'taxCode' => StripeGateway::DELIVERY_TAX_CODE]] : $lines;
    }

    /**
     * A discounted item is sent as one line, because its new price may not divide evenly by the quantity.
     *
     * @return array{name: string, cents: int, quantity: int, taxCode?: string}
     */
    private function line(OrderItem $item): array
    {
        $name = "{$item->product_name}, {$item->variant_title}";
        $discount = Money::cents($item->discount);

        return [
            ...$discount > 0
                ? ['name' => "{$item->quantity} × {$name} (after discount)", 'cents' => Money::cents($item->total) - $discount, 'quantity' => 1]
                : ['name' => $name, 'cents' => Money::cents($item->price), 'quantity' => $item->quantity],
            ...$item->is_gift_card ? ['taxCode' => StripeGateway::GIFT_CARD_TAX_CODE] : [],
        ];
    }
}
