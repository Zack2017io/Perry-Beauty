<?php

namespace Modules\Groups\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GroupRequest extends FormRequest
{
    use ValidatesTiers;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('customer_groups')->ignore($this->route('group'))],
            'intro' => ['nullable', 'string', 'max:5000'],
            'is_open' => ['required', 'boolean'],
            'questions' => ['present', 'array', 'max:20'],
            'questions.*' => ['array:label,type,is_required'],
            'questions.*.label' => ['required', 'string', 'max:200'],
            'questions.*.type' => ['required', Rule::in(['text', 'file'])],
            'questions.*.is_required' => ['required', 'boolean'],
            ...$this->tierRules(),
            'minimum_subtotal' => ['nullable', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'allows_discounts' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'questions.*.label.required' => 'Enter a question.',
            'minimum_subtotal' => 'Enter an amount such as 200, or leave it empty.',
            ...$this->tierMessages(),
        ];
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        return [...$this->validated(), 'questions' => array_values($this->validated('questions')), 'tiers' => $this->tiers(), 'minimum_quantity' => $this->minimumQuantity()];
    }
}
