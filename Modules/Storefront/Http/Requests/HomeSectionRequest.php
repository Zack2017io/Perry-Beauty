<?php

namespace Modules\Storefront\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Storefront\Enums\SectionType;
use Modules\Storefront\Models\MenuLink;

class HomeSectionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(SectionType::class)],
            'heading' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
            'button_label' => ['nullable', 'required_with:button_url', 'string', 'max:50'],
            'button_url' => ['nullable', 'required_with:button_label', 'string', 'max:255', MenuLink::URL_RULE],
            'collection_id' => ['nullable', 'integer', 'exists:collections,id'],
            'position' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_visible' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['button_url.regex' => 'Start with / for a page of this shop, or https:// for another site.'];
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        return Arr::except($this->validated(), 'photo');
    }
}
