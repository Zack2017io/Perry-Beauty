<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Sales\Services\Bag;
use Modules\Sales\Services\Discounts;

class BagDiscountController
{
    public function __construct(private readonly Bag $bag) {}

    public function store(Request $request, Discounts $discounts): RedirectResponse
    {
        $code = Str::upper(trim($request->validate(['code' => ['required', 'string', 'max:40']])['code']));

        if ($problem = $discounts->codeProblem($code, $this->bag->lines()->whereNull('problem'), $request->user('customer')?->email)) {
            throw ValidationException::withMessages(['code' => $problem]);
        }

        $this->bag->cart()?->update(['discount_code' => $code]);

        return back();
    }

    public function destroy(): RedirectResponse
    {
        $this->bag->cart()?->update(['discount_code' => null]);

        return back();
    }
}
