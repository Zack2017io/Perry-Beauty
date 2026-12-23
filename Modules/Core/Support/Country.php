<?php

namespace Modules\Core\Support;

use Closure;
use Locale;
use ResourceBundle;

/**
 * Country codes and names, from the data that comes with PHP.
 */
class Country
{
    /** Codes in that data which are not countries, such as the European Union. */
    private const NOT_COUNTRIES = ['EU', 'EZ', 'QO', 'UN', 'XA', 'XB', 'ZZ'];

    /** @return list<array{code: string, name: string}> */
    public static function all(): array
    {
        return collect(ResourceBundle::create(app()->getLocale(), 'ICUDATA-region')->get('Countries'))
            ->filter(fn (string $name, int|string $code): bool => (bool) preg_match('/^[A-Z]{2}$/', (string) $code))
            ->except(self::NOT_COUNTRIES)
            ->map(fn (string $name, string $code): array => ['code' => $code, 'name' => $name])
            ->sortBy('name')->values()->all();
    }

    public static function name(string $code): string
    {
        return Locale::getDisplayRegion("-{$code}", app()->getLocale());
    }

    /** Validation rule: a real two-letter country code, such as US. */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $code, Closure $fail): void {
            if (! in_array($code, array_column(self::all(), 'code'), true)) {
                $fail('Use two-letter country codes, such as US.');
            }
        };
    }
}
