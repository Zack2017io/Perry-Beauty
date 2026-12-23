<?php

namespace Modules\Sales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Customers\Http\Requests\LowercasesEmail;
use Modules\Customers\Support\Address;
use Modules\Sales\DTOs\CheckoutData;

class CheckoutRequest extends FormRequest
{
    use LowercasesEmail;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'address' => ['required', 'array:'.implode(',', Address::FIELDS)],
            ...Address::rules('address.'),
            'shipping_rate_id' => ['required', 'integer'],
            'expected_total' => ['required', 'decimal:0,2'],
            'expected_currency' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return Address::attributes('address.');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['shipping_rate_id.required' => 'Choose how you want your order delivered.'];
    }

    public function toData(): CheckoutData
    {
        return new CheckoutData(
            email: $this->validated('email'),
            address: $this->validated('address'),
            shippingRateId: (int) $this->validated('shipping_rate_id'),
            expectedTotal: (string) $this->validated('expected_total'),
            expectedCurrency: $this->validated('expected_currency'),
            customerId: $this->user('customer')?->id,
        );
    }
}
