<?php

/*
 * Defaults for a new installation. Change them in the admin under Admin > Settings.
 */
return [
    'name' => 'Perri Beauty',
    'tagline' => 'Luxury in every strand.',
    'announcement' => null,
    'support_email' => null,
    'logo_path' => null,
    'colors' => [
        'background' => '#F8F2EB',
        'primary' => '#54392F',
        'accent' => '#C5A16D',
        'campaign' => '#E9C5C9',
        'surface' => '#FFFFFF',
        'contrast' => '#201815',
    ],
    'currencies' => ['USD', 'CAD', 'GBP', 'AUD'],
    'default_currency' => 'USD',
    // What one unit of the default currency costs, by code. Shoppers can choose the currencies that have one.
    'exchange_rates' => [],
    // Codes whose rate is fetched every day instead of typed.
    'automatic_rates' => [],
    'rates_updated_at' => null,
    'low_stock_threshold' => 5,
    // How long items stay reserved for someone who is paying.
    'minutes_to_pay' => 35,
    // A bag nobody touches is deleted after this many days.
    'bag_days' => 60,
    // New gift cards expire after this many months. Null means never.
    'gift_card_months' => null,
    // Changed on its own page in the admin, under Loyalty.
    'loyalty' => ['is_on' => false, 'points_per_unit' => '1', 'rewards' => []],
    // Changed on its own page in the admin, under Ambassadors.
    'ambassadors' => [
        'is_on' => false,
        'intro' => null,
        'commission_percentage' => null,
        'discount_percentage' => null,
        'link_days' => 30,
        'days_to_wait' => 30,
        'minimum_payout' => '0',
    ],
    'disabled_modules' => [],
];
