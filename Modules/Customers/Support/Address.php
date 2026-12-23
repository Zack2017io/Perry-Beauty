<?php

namespace Modules\Customers\Support;

use Modules\Core\Support\Country;

/**
 * The parts of a delivery address, the same for saved addresses and orders. Region and postal code
 * are optional because some countries do not use them.
 */
class Address
{
    public const FIELDS = ['name', 'line1', 'line2', 'city', 'region', 'postal_code', 'country', 'phone'];

    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            "{$prefix}name" => ['required', 'string', 'max:255'],
            "{$prefix}line1" => ['required', 'string', 'max:255'],
            "{$prefix}line2" => ['nullable', 'string', 'max:255'],
            "{$prefix}city" => ['required', 'string', 'max:255'],
            "{$prefix}region" => ['nullable', 'string', 'max:255'],
            "{$prefix}postal_code" => ['nullable', 'string', 'max:20'],
            "{$prefix}country" => ['bail', 'required', 'string', Country::rule()],
            "{$prefix}phone" => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @return array<string, string> Names for error messages, without the prefix. */
    public static function attributes(string $prefix = ''): array
    {
        return ["{$prefix}name" => 'name', "{$prefix}line1" => 'address', "{$prefix}city" => 'city', "{$prefix}country" => 'country', "{$prefix}phone" => 'phone'];
    }
}
