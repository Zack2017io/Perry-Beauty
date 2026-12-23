<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Support\Money;
use Modules\Sales\Http\Requests\CheckoutRequest;
use Modules\Sales\Services\Bag;
use Modules\Sales\Services\BagPresenter;
use Modules\Sales\Services\CheckoutService;
use Modules\Sales\Services\ShippingService;

class CheckoutController
{
    public function show(Request $request, Bag $bag, BagPresenter $presenter, ShippingService $shipping): Response|RedirectResponse
    {
        $contents = $presenter->present($bag->lines());

        if (! $contents['isReady']) {
            return to_route('shop.bag');
        }

        return Inertia::render('shop/Checkout', [
            'contents' => $contents,
            'destinations' => $shipping->destinations(Money::cents($contents['subtotal'])),
            'addresses' => $request->user('customer')?->addresses ?? [],
        ]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout): RedirectResponse
    {
        return to_route('shop.order', $checkout->placeOrder($request->toData())->token);
    }
}
