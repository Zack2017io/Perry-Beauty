<?php

namespace Modules\Sales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Sales\Enums\DiscountKind;

class DiscountRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->code)) {
            $this->merge(['code' => Str::upper(trim($this->code))]);
        }

        if ($this->kind === DiscountKind::FreeDelivery->value) {
            $this->merge(['value' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isPercentage = $this->kind === DiscountKind::Percentage->value;

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('discounts')->ignore($this->route('discount'))],
            'kind' => ['required', Rule::enum(DiscountKind::class)],
            'value' => [Rule::requiredIf($this->kind !== DiscountKind::FreeDelivery->value), 'nullable', 'decimal:0,2', 'gt:0', $isPercentage ? 'max:100' : 'max:9999999'],
            'product_ids' => ['present', 'array'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'collection_ids' => ['present', 'array'],
            'collection_ids.*' => ['integer', 'distinct', 'exists:collections,id'],
            'minimum_subtotal' => ['nullable', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'minimum_quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            // Who the shopper is only becomes known at the end of checkout, too late to take an automatic discount away.
            'once_per_customer' => ['required', 'boolean', Rule::when($this->code === null, 'declined')],
            'is_active' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), 'after:starts_at')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.regex' => 'Use letters, numbers, dashes and underscores only.',
            'code.unique' => 'Another discount uses this code.',
            'value' => $this->kind === DiscountKind::Percentage->value ? 'Enter a percentage from 0.01 to 100.' : 'Enter an amount such as 10.',
            'minimum_subtotal' => 'Enter an amount such as 50, or leave it empty.',
            'once_per_customer.declined' => 'This works only for a discount with a code.',
            'ends_at.after' => 'The end must be after the start.',
        ];
    }
}
