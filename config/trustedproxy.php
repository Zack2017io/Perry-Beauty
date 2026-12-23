<?php

/*
 * Comma-separated IPs or CIDR ranges of your own proxies. Trusting every proxy lets
 * clients fake their IP address and avoid rate limits.
 */
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
