<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Sales\Services\Bag;

/** Takes the gift card off the bag. BagDiscountController puts it on, because both codes are typed in one field. */
class BagGiftCardController
{
    public function __invoke(Bag $bag): RedirectResponse
    {
        $bag->cart()?->update(['gift_card_id' => null]);

        return back();
    }
}
