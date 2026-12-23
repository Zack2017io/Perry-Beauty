<?php

namespace Modules\Sales\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Support\Country;
use Modules\Sales\Models\ShippingZone;

class ShippingZoneRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Typed as "US, CA".
        if (is_string($this->countries)) {
            $this->merge(['countries' => Str::of($this->countries)->upper()->split('/[\s,]+/', flags: PREG_SPLIT_NO_EMPTY)->all()]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $price = ['decimal:0,2', 'min:0', 'max:9999999'];
        $codes = implode(',', array_keys(app(StoreSettings::class)->exchangeRates()));

        return [
            'name' => ['required', 'string', 'max:100'],
            'countries' => ['required', 'array', 'max:250'],
            'countries.*' => ['bail', 'distinct', Country::rule(), $this->isInNoOtherZone(...)],
            'rates' => ['required', 'array', 'max:20'],
            'rates.*' => ['array:name,price,free_from,delivery_estimate,prices,free_from_prices'],
            'rates.*.name' => ['required', 'string', 'max:100'],
            'rates.*.price' => ['required', ...$price],
            'rates.*.free_from' => ['nullable', ...$price],
            'rates.*.prices' => [$codes ? "array:{$codes}" : 'prohibited'],
            'rates.*.prices.*' => ['nullable', ...$price],
            'rates.*.free_from_prices' => [$codes ? "array:{$codes}" : 'prohibited'],
            'rates.*.free_from_prices.*' => ['nullable', ...$price],
            'rates.*.delivery_estimate' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'countries.required' => 'Enter at least one country.',
            'countries.*.distinct' => 'A country is listed twice.',
            'rates.required' => 'Add at least one delivery method.',
            'rates.*.name.required' => 'Enter a name.',
            'rates.*.prices.*' => 'Enter a price such as 12.50.',
            'rates.*.free_from_prices.*' => 'Enter an amount such as 100.',
            'rates.*.price' => 'Enter a price such as 12.50, or 0 for free delivery.',
            'rates.*.free_from' => 'Enter an amount such as 100, or leave it empty.',
        ];
    }

    /** @return list<array<string, mixed>> Without the currencies left empty, which are converted. */
    public function rates(): array
    {
        $filled = fn (array $prices): array => array_filter($prices, fn (?string $price): bool => $price !== null);

        return array_values(array_map(fn (array $rate): array => [
            ...$rate,
            'prices' => $filled($rate['prices'] ?? []),
            'free_from_prices' => $filled($rate['free_from_prices'] ?? []),
        ], $this->validated('rates')));
    }

    private function isInNoOtherZone(string $attribute, string $code, Closure $fail): void
    {
        $other = ShippingZone::query()->whereJsonContains('countries', $code)->whereKeyNot($this->route('zone')?->id)->value('name');

        if ($other) {
            $fail(Country::name($code)." is already in {$other}.");
        }
    }
}
