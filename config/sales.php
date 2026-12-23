<?php

/*
 * Payments are not connected yet, so an order placed now is an order nobody paid for. Checkout is
 * therefore closed, and can be opened only outside production, to test it.
 */
return [
    'checkout_open' => env('CHECKOUT_OPEN', false) && env('APP_ENV') !== 'production',
];
