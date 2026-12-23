<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Messages;
use Modules\Core\Services\Notify;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;
use Modules\Sales\Services\OrderPayments;
use Modules\Sales\Services\OrderPresenter;

class CustomerOrderController
{
    public function __construct(private readonly OrderPresenter $presenter) {}

    public function index(Request $request): Response
    {
        return Inertia::render('shop/account/Orders', [
            'orders' => Order::query()->where('customer_id', $request->user('customer')->id)->where('status', '!=', OrderStatus::Unpaid)->latest('id')->simplePaginate(20)
                ->through(fn (Order $order): array => [...$this->presenter->summary($order), 'token' => $order->token]),
        ]);
    }

    /** Guests have no account, so whoever holds the long random link may see the order. */
    public function show(string $token, Messages $messages, OrderPayments $payments): Response|RedirectResponse
    {
        $order = Order::query()->where('token', $token)->firstOrFail();
        // Customers land here straight from the payment page. If Stripe does not answer, the scheduler asks again.
        rescue(fn () => $payments->sync($order));

        if (! $order->exists) {
            Notify::error('Your payment did not go through. Nothing was ordered.');

            return to_route('shop.bag');
        }

        return Inertia::render('shop/Order', [
            'order' => $this->presenter->details($order),
            'message' => $messages->text($order->hasOnlyGiftCards() && $order->status === OrderStatus::Delivered ? 'order_gift_cards' : "order_{$order->status->value}_page", ['order' => $order->id]),
            'reviewUrl' => in_array($order->status, OrderStatus::reviewable(), true) && ! $order->hasOnlyGiftCards() ? "/orders/{$token}/review" : null,
        ]);
    }
}
