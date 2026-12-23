<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Sales\Services\Bag;
use Modules\Sales\Services\Discounts;
use Modules\Sales\Services\GiftCardPayments;
use Modules\Sales\Services\GiftCards;

/** Takes the code of a discount or of a gift card. */
class BagDiscountController
{
    public function __construct(private readonly Bag $bag) {}

    public function store(Request $request, Discounts $discounts, GiftCards $giftCards, GiftCardPayments $payments): RedirectResponse
    {
        $code = Str::upper(trim($request->validate(['code' => ['required', 'string', 'max:40']])['code']));
        $lines = $this->bag->lines()->whereNull('problem');
        $card = $giftCards->find($code);
        $problem = $card
            ? $payments->problem($card, $lines->isNotEmpty() && $lines->every->isGiftCard())
            : $discounts->codeProblem($code, $lines, $request->user('customer')?->email);

        if ($problem) {
            throw ValidationException::withMessages(['code' => $problem]);
        }

        $this->bag->cart()?->update($card ? ['gift_card_id' => $card->id] : ['discount_code' => $code]);

        return back();
    }

    public function destroy(): RedirectResponse
    {
        $this->bag->cart()?->update(['discount_code' => null]);

        return back();
    }
}
