<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\Notify;
use Modules\Sales\Http\Requests\BagItemRequest;
use Modules\Sales\Services\Bag;
use Modules\Sales\Services\BagPresenter;
use Modules\Sales\Services\Discounts;
use Modules\Sales\Services\GiftCardPayments;
use Modules\Sales\Services\OrderPayments;

class BagController
{
    public function __construct(private readonly Bag $bag) {}

    public function show(Request $request, BagPresenter $presenter, Discounts $discounts, GiftCardPayments $giftCards, OrderPayments $payments): Response
    {
        $payments->leave($this->bag->cart());

        $lines = $this->bag->lines();
        $discount = $discounts->forBag($lines, $this->bag->cart(), $request->user('customer')?->email);

        return Inertia::render('shop/Bag', ['contents' => $presenter->present($lines, $discount, $giftCards->forBag($this->bag->cart(), $lines))]);
    }

    public function store(BagItemRequest $request, ProductVariant $variant): RedirectResponse
    {
        $this->bag->add($variant, $request->integer('quantity'));

        if ($request->boolean('buy_now')) {
            return to_route('shop.checkout');
        }

        Notify::success("{$variant->product->name} is in your bag.");

        return back();
    }

    public function update(BagItemRequest $request, ProductVariant $variant): RedirectResponse
    {
        $this->bag->setQuantity($variant, $request->integer('quantity'));

        return to_route('shop.bag');
    }

    public function destroy(int $variant): RedirectResponse
    {
        $this->bag->remove($variant);

        return to_route('shop.bag');
    }
}
