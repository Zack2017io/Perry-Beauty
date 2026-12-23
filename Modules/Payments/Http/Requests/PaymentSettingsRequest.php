<?php

namespace Modules\Payments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Payments\Services\StripeGateway;

class PaymentSettingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_on' => ['required', 'boolean'],
            'secret_key' => ['nullable', 'string', 'max:255', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9_]+$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['secret_key.regex' => 'A secret key starts with sk_ or rk_.'];
    }

    /** @return list<\Closure> */
    public function after(StripeGateway $stripe): array
    {
        return [function (Validator $validator) use ($stripe): void {
            if ($validator->errors()->isEmpty() && $this->filled('secret_key') && ! rescue(fn (): bool => $stripe->accepts($this->secret_key), false)) {
                $validator->errors()->add('secret_key', 'Stripe did not accept this key. Check that it is complete and may write Checkout Sessions.');
            }
        }];
    }
}
