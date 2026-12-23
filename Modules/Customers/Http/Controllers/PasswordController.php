<?php

namespace Modules\Customers\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customers\Http\Requests\PasswordLinkRequest;
use Modules\Customers\Http\Requests\PasswordResetRequest;
use Modules\Customers\Models\Customer;

class PasswordController
{
    public function request(): Response
    {
        return Inertia::render('shop/account/ForgotPassword', ['status' => session('status')]);
    }

    public function email(PasswordLinkRequest $request): RedirectResponse
    {
        Password::broker('customers')->sendResetLink($request->validated());

        // The same answer whether or not the account exists.
        return back()->with('status', 'If that email has an account, a link to choose a new password is on its way.');
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('shop/account/ResetPassword', ['token' => $token, 'email' => $request->string('email')]);
    }

    public function update(PasswordResetRequest $request): RedirectResponse
    {
        $status = Password::broker('customers')->reset($request->validated(), $this->save(...));

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __(Password::INVALID_TOKEN)]);
        }

        return to_route('shop.account.login')->with('status', 'Your password was changed. Sign in with the new one.');
    }

    private function save(Customer $customer, string $password): void
    {
        $customer->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        event(new PasswordReset($customer));
    }
}
