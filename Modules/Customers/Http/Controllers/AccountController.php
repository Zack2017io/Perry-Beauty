<?php

namespace Modules\Customers\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Core\Support\Country;
use Modules\Customers\Http\Requests\AccountRequest;
use Modules\Customers\Models\CustomerAddress;

class AccountController
{
    public function show(Request $request): Response
    {
        return Inertia::render('shop/account/Account', [
            'addresses' => $request->user('customer')->addresses->map(fn (CustomerAddress $address): array => [
                ...$address->only(['id', ...$address->getFillable()]),
                'countryName' => Country::name($address->country),
            ]),
        ]);
    }

    public function update(AccountRequest $request): RedirectResponse
    {
        $request->user('customer')->update($request->values());
        Notify::success('Your details were saved.');

        return to_route('shop.account');
    }
}
