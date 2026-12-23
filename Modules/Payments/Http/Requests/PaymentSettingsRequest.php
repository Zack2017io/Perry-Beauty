<?php

namespace Modules\Payments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Payments\Services\PaymentSettings;
use Modules\Payments\Services\StripeGateway;

class PaymentSettingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_on' => ['required', 'boolean'],
            'collects_tax' => ['boolean'],
            'secret_key' => ['nullable', 'string', 'max:255', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9_]+$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['secret_key.regex' => 'A secret key starts with sk_ or rk_.'];
    }

    /** @return list<\Closure> */
    public function after(StripeGateway $stripe, PaymentSettings $settings): array
    {
        return [function (Validator $validator) use ($stripe): void {
            if ($validator->errors()->isEmpty() && $this->filled('secret_key') && ! rescue(fn (): bool => $stripe->accepts($this->secret_key), false)) {
                $validator->errors()->add('secret_key', 'Stripe did not accept this key. Check that it is complete and may write Checkout Sessions.');
            }
        }, function (Validator $validator) use ($stripe, $settings): void {
            $key = $this->secret_key ?? $settings->secretKey();

            if ($validator->errors()->isEmpty() && $this->boolean('collects_tax') && ! ($key && rescue(fn (): bool => $stripe->isTaxReady($key), false))) {
                $validator->errors()->add('collects_tax', 'Stripe Tax is not ready. Finish its setup in your Stripe account, then try again. A restricted key must be able to read Tax and write Customers.');
            }
        }];
    }
}
