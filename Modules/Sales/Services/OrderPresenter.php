<?php

namespace Modules\Sales\Services;

use Modules\Core\Support\Country;
use Modules\Sales\Models\Order;

class OrderPresenter
{
    /** @return array<string, mixed> One line in a list of orders. */
    public function summary(Order $order): array
    {
        return [
            ...$order->only(['id', 'status', 'email', 'currency', 'total']),
            'createdAt' => $order->created_at->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public function details(Order $order): array
    {
        return [
            ...$this->summary($order),
            ...$order->only(['subtotal', 'shipping_name', 'shipping_price', 'tracking_number', 'tracking_url', 'refunded_total', 'tax_total', 'discount_name', 'discount_total', 'gift_card_total']),
            'giftCardLastFour' => $order->giftCard?->last_four,
            'isPaid' => $order->isPaid(),
            'address' => [...$order->address, 'countryName' => Country::name($order->address['country'])],
            'items' => $order->items->map->only(['id', 'product_name', 'variant_title', 'sku', 'price', 'quantity', 'total'])->all(),
        ];
    }
}
