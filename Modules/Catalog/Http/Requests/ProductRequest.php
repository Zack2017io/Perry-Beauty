<?php

namespace Modules\Catalog\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Catalog\DTOs\ProductData;
use Modules\Catalog\Enums\ProductStatus;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->sku_prefix)) {
            $this->merge(['sku_prefix' => Str::upper($this->sku_prefix)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::enum(ProductStatus::class), $this->canBeSold(...)],
            'sku_prefix' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9-]*$/'],
            'specifications' => ['present', 'array', 'max:30'],
            'specifications.*' => ['array:name,value'],
            'specifications.*.name' => ['required', 'string', 'max:100'],
            'specifications.*.value' => ['required', 'string', 'max:500'],
            'is_gift_card' => ['boolean'],
            'collection_ids' => ['present', 'array'],
            'collection_ids.*' => ['integer', 'distinct', 'exists:collections,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sku_prefix.regex' => 'Use letters, numbers and dashes only.',
            'specifications.*.*.required' => 'Fill in both the name and the value.',
        ];
    }

    private function canBeSold(string $attribute, mixed $value, Closure $fail): void
    {
        $hasPrice = $this->route('product')?->variants()->whereNotNull('price')->exists();

        if ($value === ProductStatus::Active->value && ! $hasPrice) {
            $fail('Set at least one price before making this product active.');
        }
    }

    public function toData(): ProductData
    {
        return new ProductData(
            name: $this->validated('name'),
            description: $this->validated('description'),
            status: $this->enum('status', ProductStatus::class),
            skuPrefix: $this->validated('sku_prefix'),
            specifications: array_values($this->validated('specifications')),
            collectionIds: array_map(intval(...), $this->validated('collection_ids')),
            isGiftCard: $this->boolean('is_gift_card'),
        );
    }
}
