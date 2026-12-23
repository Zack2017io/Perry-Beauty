<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Support\Money;
use Modules\Payments\Services\PaymentSettings;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Http\Requests\CheckoutRequest;
use Modules\Sales\Services\Bag;
use Modules\Sales\Services\BagPresenter;
use Modules\Sales\Services\CheckoutService;
use Modules\Sales\Services\Discounts;
use Modules\Sales\Services\GiftCardPayments;
use Modules\Sales\Services\OrderPayments;
use Modules\Sales\Services\ShippingService;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController
{
    public function show(Request $request, Bag $bag, BagPresenter $presenter, Discounts $discounts, GiftCardPayments $giftCards, OrderPayments $payments, PaymentSettings $settings, ShippingService $shipping): Response|RedirectResponse
    {
        $left = $payments->leave($bag->cart());

        if ($left?->status === OrderStatus::Placed) {
            return to_route('shop.order', $left->token);
        }

        $lines = $bag->lines();
        $discount = $discounts->forBag($lines, $bag->cart(), $request->user('customer')?->email);
        $contents = $presenter->present($lines, $discount, $giftCards->forBag($bag->cart(), $lines));

        if (! $contents['isReady']) {
            return to_route('shop.bag');
        }

        return Inertia::render('shop/Checkout', [
            'contents' => $contents,
            'destinations' => $shipping->destinations(Money::cents($contents['subtotal']) - $discount->cents(), $discount->freesDelivery(), $contents['isByEmail']),
            'addresses' => $request->user('customer')?->addresses ?? [],
            'collectsTax' => $settings->collectsTax(),
            'left' => $left?->only(['email', 'address']),
        ]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout): HttpResponse
    {
        return Inertia::location($checkout->placeOrder($request->toData()));
    }
}
