<?php

namespace Modules\Customers\Http\Requests;

use Illuminate\Support\Str;

/**
 * Stores and looks up emails in lower case, so one person cannot end up with two accounts.
 */
trait LowercasesEmail
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }
}
