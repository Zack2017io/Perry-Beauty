<?php

namespace Modules\Storefront\Services;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Support\Money;

/**
 * The currency this shopper chose, found by a cookie, and what things cost in it.
 */
class ShopCurrency
{
    public const COOKIE = 'currency';

    private const MINUTES_TO_REMEMBER = 365 * 24 * 60;

    public function __construct(private readonly StoreSettings $settings) {}

    public function code(): string
    {
        $chosen = request()->cookie(self::COOKIE);

        return is_string($chosen) && in_array($chosen, $this->choices(), true) ? $chosen : $this->baseCode();
    }

    /** @return list<string> */
    public function choices(): array
    {
        return [$this->baseCode(), ...array_keys($this->settings->exchangeRates())];
    }

    public function choose(string $code): void
    {
        Cookie::queue(self::COOKIE, $code, self::MINUTES_TO_REMEMBER);
    }

    /** The store's own currency, in which its prices are typed. */
    public function baseCode(): string
    {
        return $this->settings->get('default_currency');
    }

    /** What one unit of the store's own currency costs in the shopper's. */
    public function rate(): float
    {
        return $this->settings->exchangeRates()[$this->code()] ?? 1.0;
    }

    /** What one unit of any currency costs in the shopper's. Null when the store has no rate for it. */
    public function rateFrom(string $currency): ?float
    {
        $rates = [...$this->settings->exchangeRates(), $this->baseCode() => 1.0];

        return isset($rates[$currency]) ? $this->rate() / $rates[$currency] : null;
    }

    /** The fixed price in this currency, or else the converted one. Null when it is not for sale. */
    public function price(ProductVariant $variant): ?string
    {
        return $variant->price === null ? null : $this->amount($variant->price, $variant->prices ?? []);
    }

    /** The same as price(), for sorting and filtering in the database. */
    public function priceColumn(): Expression
    {
        $code = $this->code();

        // Both come from validated settings: a three-letter code and a number.
        return DB::raw($code === $this->baseCode() ? 'price' : sprintf("coalesce((prices->>'%s')::numeric, round(price * %.10F, 2))", $code, $this->rate()));
    }

    /** @param  array<string, string>  $fixed  Amounts by currency code that are used as they are. */
    public function amount(string $amount, array $fixed): string
    {
        return $this->code() === $this->baseCode() ? $amount : $fixed[$this->code()] ?? $this->convert($amount);
    }

    public function convert(string $amount): string
    {
        return Money::amount((int) round(Money::cents($amount) * $this->rate()));
    }
}
