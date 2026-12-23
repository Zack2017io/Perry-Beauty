<?php

namespace Modules\Sales\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Sales\Models\Order;

/**
 * A shopper is about to pay for an order. Sent while their request and the transaction are still
 * open, so a listener can read their cookies. The order is deleted if it is never paid.
 */
class OrderReserved
{
    use Dispatchable;

    public function __construct(public readonly Order $order) {}
}
