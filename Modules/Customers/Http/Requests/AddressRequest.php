<?php

namespace Modules\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Customers\Support\Address;

class AddressRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return Address::rules();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return Address::attributes();
    }
}
