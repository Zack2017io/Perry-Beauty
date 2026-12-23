<?php

namespace Modules\Groups\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GroupProductRequest extends FormRequest
{
    use ValidatesTiers;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $variantIds = $this->route('product')->variants()->pluck('id')->implode(',');

        return [
            ...$this->tierRules(),
            'prices' => ['present', "array:{$variantIds}"],
            'prices.*' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['prices.*' => 'Enter a price such as 12.50.', ...$this->tierMessages()];
    }

    /** @return array{tiers: list<array<string, mixed>>, minimum_quantity: ?int, prices: array<int, string>} */
    public function values(): array
    {
        return [
            'tiers' => $this->tiers(),
            'minimum_quantity' => $this->minimumQuantity(),
            'prices' => array_filter($this->validated('prices'), fn (mixed $price): bool => $price !== null),
        ];
    }
}
