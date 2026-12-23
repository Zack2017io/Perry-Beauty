<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;
use Modules\Sales\Services\OrderPresenter;

class CustomerOrderController
{
    public function __construct(private readonly OrderPresenter $presenter) {}

    public function index(Request $request): Response
    {
        return Inertia::render('shop/account/Orders', [
            'orders' => Order::query()->where('customer_id', $request->user('customer')->id)->latest('id')->simplePaginate(20)
                ->through(fn (Order $order): array => [...$this->presenter->summary($order), 'token' => $order->token]),
        ]);
    }

    /** Guests have no account, so whoever holds the long random link may see the order. */
    public function show(string $token): Response
    {
        $order = Order::query()->where('token', $token)->firstOrFail();

        return Inertia::render('shop/Order', [
            'order' => $this->presenter->details($order),
            'reviewUrl' => in_array($order->status, OrderStatus::reviewable(), true) ? "/orders/{$token}/review" : null,
        ]);
    }
}
