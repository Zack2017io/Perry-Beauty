<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Services\Notify;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;
use Modules\Sales\Services\Bag;

/**
 * Puts several items in the bag at once: from the order form, or from an earlier order.
 */
class BagItemsController
{
    public function __construct(private readonly Bag $bag) {}

    public function store(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'quantities' => ['required', 'array', 'max:1000'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:'.Bag::MAX_QUANTITY],
        ]);

        return $this->add(array_filter(array_map(intval(...), $values['quantities'])));
    }

    public function again(string $token): RedirectResponse
    {
        $order = Order::query()->where('token', $token)->where('status', '!=', OrderStatus::Unpaid)->firstOrFail();

        return $this->add($order->items->pluck('quantity', 'product_variant_id')->all());
    }

    /** @param  array<int, int>  $quantities */
    private function add(array $quantities): RedirectResponse
    {
        $problems = $this->bag->addMany($quantities);

        if (count($quantities) > count($problems)) {
            Notify::success('The items are in your bag.');
        }

        if ($problems) {
            Notify::warning('Not added: '.implode(' ', $problems));
        }

        return $quantities ? to_route('shop.bag') : back();
    }
}
