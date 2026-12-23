<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\CorePermission;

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
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'disabled_modules' => ['present', 'array'],
            'disabled_modules.*' => ['string', 'distinct', Rule::in(array_keys(config('modules')))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'currencies.*.regex' => 'Use three-letter currency codes, such as USD.',
            'default_currency.in_array' => 'The default currency must be one of the store currencies.',
        ];
    }
}
