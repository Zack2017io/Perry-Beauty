<?php

namespace Modules\Sales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\Money;

class RefundRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999']];
    }

    public function cents(): int
    {
        return Money::cents((string) $this->validated('amount'));
    }
}
