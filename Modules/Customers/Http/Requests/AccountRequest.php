<?php

namespace Modules\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountRequest extends FormRequest
{
    use LowercasesEmail;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('customers')->ignore($this->user('customer'))],
            // Someone who finds the page open must not be able to take over the account.
            'current_password' => [Rule::requiredIf($this->isSensitive()), 'nullable', 'string', 'current_password:customer'],
            'password' => ['nullable', 'string', 'confirmed', Password::default()],
        ];
    }

    private function isSensitive(): bool
    {
        return $this->filled('password') || $this->email !== $this->user('customer')->email;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['current_password.required' => 'Enter your current password to change your email or password.'];
    }

    /** @return array<string, string> */
    public function values(): array
    {
        return array_filter($this->safe(['name', 'email', 'password']));
    }
}
