<?php

namespace Modules\Storefront\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Storefront\Services\ShopCurrency;

class CurrencyController
{
    public function __invoke(Request $request, ShopCurrency $currency): RedirectResponse
    {
        $currency->choose($request->validate(['currency' => ['required', 'string', Rule::in($currency->choices())]])['currency']);

        return back();
    }
}
