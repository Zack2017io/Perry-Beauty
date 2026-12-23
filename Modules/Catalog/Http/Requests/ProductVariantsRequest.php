<?php

namespace Modules\Catalog\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Core\Services\StoreSettings;

class ProductVariantsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['variants' => array_map(
            fn (mixed $row): mixed => is_array($row) && is_string($row['sku'] ?? null) ? [...$row, 'sku' => Str::upper($row['sku'])] : $row,
            (array) $this->variants,
        )]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $product = $this->route('product');
        $variantIds = $product->variants()->pluck('id')->all();
        $currencies = array_keys(app(StoreSettings::class)->exchangeRates());
        $price = ['nullable', 'decimal:0,2', 'min:0.01', 'max:9999999'];

        return [
            'variants' => ['bail', 'required', 'array', $this->keepOnePriceWhenActive(...)],
            'variants.*' => ['array:id,sku,price,prices'],
            'variants.*.id' => ['required', 'integer', 'distinct', Rule::in($variantIds)],
            'variants.*.sku' => [
                'required', 'string', 'max:64', 'distinct', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/',
                Rule::unique('product_variants', 'sku')->withoutTrashed()->whereNot('product_id', $product->id),
            ],
            'variants.*.price' => ['present', ...$price],
            'variants.*.prices' => [$currencies ? 'array:'.implode(',', $currencies) : 'prohibited'],
            ...array_fill_keys(array_map(fn (string $code): string => "variants.*.prices.{$code}", $currencies), $price),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'variants.*.sku.required' => 'Enter a SKU.',
            'variants.*.sku.distinct' => 'This SKU is used twice.',
            'variants.*.sku.unique' => 'Another product uses this SKU.',
            'variants.*.sku.regex' => 'Use letters, numbers, dots and dashes only.',
            'variants.*.prices.*' => 'Enter a price such as 24.99.',
            'variants.*.price' => 'Enter a price such as 24.99.',
        ];
    }

    private function keepOnePriceWhenActive(string $attribute, mixed $rows, Closure $fail): void
    {
        $hasPrice = array_filter(array_column($rows, 'price'), fn (mixed $price): bool => $price !== null && $price !== '');

        if (! $hasPrice && $this->route('product')->status === ProductStatus::Active) {
            $fail('An active product needs at least one price. Change it to draft or archived first.');
        }
    }

    /** @return list<array{id: int, sku: string, price: ?string, prices?: array<string, ?string>}> */
    public function rows(): array
    {
        return array_values($this->validated('variants'));
    }
}
