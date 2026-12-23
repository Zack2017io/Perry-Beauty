<?php

namespace Modules\Storefront\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Catalog\Models\ProductOptionValue;
use Modules\Storefront\Repositories\ShopProducts;

/**
 * The lengths, shades and other options across all products, each listed once.
 */
class OptionGuide
{
    public function __construct(private readonly ShopProducts $products) {}

    /** @return list<array{name: string, hasSwatches: bool, values: list<array<string, mixed>>}> */
    public function all(?int $collectionId = null): array
    {
        return $this->products->optionValues($collectionId)
            ->groupBy(fn (ProductOptionValue $value): string => $value->option->name)
            ->map(fn (Collection $values, string $name): array => [
                'name' => $name,
                'hasSwatches' => $values->contains(fn (ProductOptionValue $value): bool => $value->option->has_swatches),
                'values' => $values->unique(fn (ProductOptionValue $value): string => Str::lower($value->name))
                    ->sortBy('name', SORT_NATURAL)
                    ->map(fn (ProductOptionValue $value): array => $value->only(['id', 'name', 'code', 'swatch']))->values()->all(),
            ])->values()->all();
    }

    /** @return list<array{name: string, hasSwatches: bool, values: list<array<string, mixed>>}> */
    public function shades(): array
    {
        return array_values(array_filter($this->all(), fn (array $option): bool => $option['hasSwatches']));
    }
}
