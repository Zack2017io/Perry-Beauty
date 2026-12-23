<?php

namespace Modules\Customers\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customers\Http\Requests\RegisterRequest;
use Modules\Customers\Http\Requests\SignInRequest;
use Modules\Customers\Models\Customer;

class SessionController
{
    public function create(Request $request): Response
    {
        if ($request->query('to') === 'checkout') {
            redirect()->setIntendedUrl(route('shop.checkout'));
        }

        return Inertia::render('shop/account/SignIn', ['status' => session('status')]);
    }

    public function store(SignInRequest $request): RedirectResponse
    {
        if (! Auth::guard('customer')->attempt($request->validated(), $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $this->enter($request);
    }

    public function register(): Response
    {
        return Inertia::render('shop/account/Register');
    }

    public function storeRegistration(RegisterRequest $request): RedirectResponse
    {
        Auth::guard('customer')->login(Customer::query()->create($request->validated()));

        return $this->enter($request);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        // Not invalidate(), which would also sign out someone using the admin in this browser.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return to_route('shop.home');
    }

    private function enter(Request $request): RedirectResponse
    {
        $request->session()->regenerate();

        return redirect()->intended(route('shop.account'));
    }
}
