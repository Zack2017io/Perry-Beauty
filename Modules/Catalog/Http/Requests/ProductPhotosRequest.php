<?php

namespace Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Models\ProductOptionValue;

class ProductPhotosRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $product = $this->route('product');
        $valueIds = ProductOptionValue::query()->whereIn('product_option_id', $product->options()->select('id'))->pluck('id')->all();

        return [
            'photos' => ['required', 'array'],
            'photos.*' => ['array:id,alt,product_option_value_id'],
            'photos.*.id' => ['required', 'integer', 'distinct', Rule::in($product->photos()->pluck('id')->all())],
            'photos.*.alt' => ['required', 'string', 'max:255'],
            'photos.*.product_option_value_id' => ['present', 'nullable', 'integer', Rule::in($valueIds)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['photos.*.alt.required' => 'Describe the photo for people who cannot see it.'];
    }
}
