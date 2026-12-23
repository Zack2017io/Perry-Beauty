<?php

namespace Modules\Support\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Services\CustomerMedia;
use Modules\Support\Enums\TicketCategory;

class HelpRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'order_number' => ['nullable', 'string', 'max:50'],
            'satisfaction' => ['nullable', 'integer', 'between:1,5'],
            'category' => ['required', Rule::enum(TicketCategory::class)],
            'message' => ['required', 'string', 'max:5000'],
            ...CustomerMedia::rules(),
        ];
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        return $this->safe(['name', 'email', 'order_number', 'satisfaction', 'category']);
    }
}
