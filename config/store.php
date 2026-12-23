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
    'low_stock_threshold' => 5,
    'disabled_modules' => [],
];
