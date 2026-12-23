<?php

namespace Modules\Customers\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Core\Support\Country;
use Modules\Customers\Http\Requests\AddressRequest;

/**
 * Addresses are always looked up through the signed-in customer, so nobody reaches another's.
 */
class AddressController
{
    public function create(): Response
    {
        return Inertia::render('shop/account/AddressForm', ['address' => null, 'countries' => Country::all()]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $request->user('customer')->addresses()->create($request->validated());

        return $this->saved();
    }

    public function edit(Request $request, int $address): Response
    {
        return Inertia::render('shop/account/AddressForm', [
            'address' => $request->user('customer')->addresses()->findOrFail($address),
            'countries' => Country::all(),
        ]);
    }

    public function update(AddressRequest $request, int $address): RedirectResponse
    {
        $request->user('customer')->addresses()->findOrFail($address)->update($request->validated());

        return $this->saved();
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $request->user('customer')->addresses()->findOrFail($address)->delete();
        Notify::success('The address was deleted.');

        return to_route('shop.account');
    }

    private function saved(): RedirectResponse
    {
        Notify::success('The address was saved.');

        return to_route('shop.account');
    }
}
