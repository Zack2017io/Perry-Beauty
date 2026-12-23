<?php

namespace Modules\Storefront\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PageRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:50000'],
            'is_visible' => ['required', 'boolean'],
        ];
    }
}
