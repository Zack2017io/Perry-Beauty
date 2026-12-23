<?php

namespace Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Catalog\DTOs\CollectionData;

class CollectionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_visible' => ['required', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
        ];
    }

    public function toData(): CollectionData
    {
        return new CollectionData(
            name: $this->validated('name'),
            description: $this->validated('description'),
            isVisible: $this->boolean('is_visible'),
            photo: $this->file('photo'),
        );
    }
}
