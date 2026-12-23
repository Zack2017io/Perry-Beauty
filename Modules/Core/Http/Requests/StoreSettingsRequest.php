<?php

namespace Modules\Core\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Support\Money;

class StoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(CorePermission::ManageSettings);
    }

    protected function prepareForValidation(): void
    {
        // Typed as "USD, CAD, GBP".
        if (is_string($this->currencies)) {
            $this->merge(['currencies' => Str::of($this->currencies)->upper()->split('/[\s,]+/', flags: PREG_SPLIT_NO_EMPTY)->all()]);
        }

        $isOther = fn (mixed $code): bool => $code !== $this->default_currency && in_array($code, (array) $this->currencies, true);

        $this->merge([
            // Left empty means shoppers cannot choose that currency yet.
            'exchange_rates' => array_filter(
                (array) $this->exchange_rates,
                fn (mixed $rate, string $code): bool => $rate !== null && $isOther($code),
                ARRAY_FILTER_USE_BOTH,
            ),
            'automatic_rates' => array_values(array_filter((array) $this->automatic_rates, $isOther)),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $colors = array_keys(config('store.colors'));

        return [
            'name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'announcement' => ['nullable', 'string', 'max:200'],
            'support_email' => ['nullable', 'email', 'max:255'],
            // No SVG: it can carry scripts.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'colors' => ['required', 'array:'.implode(',', $colors), 'required_array_keys:'.implode(',', $colors)],
            'colors.*' => ['required', 'hex_color', 'size:7'],
            'currencies' => ['required', 'array', 'min:1'],
            'currencies.*' => ['string', 'distinct', 'regex:/^[A-Z]{3}$/'],
            'default_currency' => ['required', 'string', 'in_array:currencies.*'],
            'exchange_rates' => ['array'],
            'exchange_rates.*' => ['bail', 'decimal:0,10', 'gt:0', 'max:1000000', fn (string $attribute, mixed $rate, Closure $fail) => $this->needsCents(Str::afterLast($attribute, '.'), $fail)],
            'automatic_rates' => ['array'],
            'automatic_rates.*' => ['bail', 'string', 'distinct', fn (string $attribute, string $code, Closure $fail) => $this->needsCents($code, $fail)],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            // Stripe keeps a payment page open for 30 minutes at least and 24 hours at most.
            'minutes_to_pay' => ['required', 'integer', 'min:31', 'max:1400'],
            'bag_days' => ['required', 'integer', 'min:1', 'max:365'],
            'gift_card_months' => ['nullable', 'integer', 'min:1', 'max:1200'],
            'disabled_modules' => ['present', 'array'],
            'disabled_modules.*' => ['string', 'distinct', Rule::in(array_keys(config('modules')))],
        ];
    }

    /** @return array<string, mixed> What to save. Forms send numbers as text. */
    public function values(): array
    {
        $numbers = $this->safe()->only(['low_stock_threshold', 'minutes_to_pay', 'bag_days', 'gift_card_months']);

        return [...$this->safe()->except('logo'), ...array_map(fn (int|string|null $number): ?int => $number === null ? null : (int) $number, $numbers)];
    }

    private function needsCents(string $code, Closure $fail): void
    {
        if (! Money::hasCents($code)) {
            $fail("{$code} has no cents, so shoppers cannot choose it.");
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'currencies.*.regex' => 'Use three-letter currency codes, such as USD.',
            'exchange_rates.*' => 'Enter a rate such as 1.37.',
            'default_currency.in_array' => 'The default currency must be one of the store currencies.',
        ];
    }
}
