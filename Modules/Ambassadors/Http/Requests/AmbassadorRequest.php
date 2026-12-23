<?php

namespace Modules\Ambassadors\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AmbassadorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->code)) {
            $this->merge(['code' => Str::upper(trim($this->code))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $ambassador = $this->route('ambassador');

        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('ambassadors')->ignore($ambassador), Rule::unique('discounts')->ignore($ambassador->discount_id)],
            'commission_percentage' => ['nullable', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.regex' => 'Use letters, numbers, dashes and underscores only.',
            'code.unique' => 'This code is already used.',
            'commission_percentage' => 'Enter a percentage from 0 to 100, or leave it empty.',
        ];
    }
}
