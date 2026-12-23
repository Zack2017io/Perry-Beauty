<?php

namespace Modules\Ambassadors\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AmbassadorProgramRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_on' => ['required', 'boolean'],
            'intro' => ['nullable', 'string', 'max:5000'],
            'commission_percentage' => ['required', 'decimal:0,2', 'gt:0', 'max:100'],
            'discount_percentage' => ['nullable', 'decimal:0,2', 'gt:0', 'max:100'],
            'link_days' => ['required', 'integer', 'min:1', 'max:365'],
            'days_to_wait' => ['required', 'integer', 'min:0', 'max:365'],
            'minimum_payout' => ['required', 'decimal:0,2', 'min:0', 'max:9999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'commission_percentage' => 'Enter a percentage from 0.01 to 100.',
            'discount_percentage' => 'Enter a percentage from 0.01 to 100, or leave it empty.',
            'minimum_payout' => 'Enter an amount such as 25.',
        ];
    }

    /** @return array<string, mixed> Forms send numbers as text. */
    public function program(): array
    {
        return [...$this->validated(), 'is_on' => $this->boolean('is_on'), 'link_days' => $this->integer('link_days'), 'days_to_wait' => $this->integer('days_to_wait')];
    }
}
