<?php

namespace Modules\Storefront\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductOption;
use Modules\Catalog\Models\ProductOptionValue;
use Modules\Catalog\Models\ProductPhoto;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\PublicFiles;

/**
 * Turns products into what the shop's pages show.
 */
class ProductPresenter
{
    public function __construct(
        private readonly Availability $availability,
        private readonly PublicFiles $files,
        private readonly ShopCurrency $currency,
        private readonly BuyerTerms $terms,
    ) {}

    /**
     * @param  Collection<int, Product>  $products
     * @return list<array<string, mixed>>
     */
    public function cards(Collection $products): array
    {
        $products->load('photos', 'options.values', 'variants.optionValues');
        $inStock = $this->availability->inStock($products->flatMap->variants->pluck('id'));

        return $products->map(function (Product $product) use ($inStock): array {
            $variants = $this->onSale($product);
            $prices = $variants->map(fn (ProductVariant $variant): ?string => $this->currency->price($variant))->sort()->values();

            return [
                ...$product->only(['id', 'name', 'slug', 'rating_average', 'rating_count']),
                'photo' => $this->photo($product->photos->first()),
                'price' => $prices->first(),
                'hasPriceRange' => $prices->first() !== $prices->last(),
                'swatches' => $this->options($product, $variants)->where('hasSwatches', true)->flatMap->values->all(),
                'isAvailable' => $variants->pluck('id')->intersect($inStock)->isNotEmpty(),
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    public function details(Product $product): array
    {
        $product->load('photos', 'options.values', 'variants.optionValues');
        $variants = $this->onSale($product);
        $inStock = $this->availability->inStock($variants->pluck('id'));

        return [
            ...$product->only(['name', 'slug', 'description', 'specifications']),
            'terms' => $this->terms($product),
            'photos' => $product->photos->map($this->photo(...))->all(),
            'options' => $this->options($product, $variants)->all(),
            'variants' => $variants->map(fn (ProductVariant $variant): array => [
                ...$variant->only(['id', 'sku']),
                'price' => $this->currency->price($variant),
                'valueIds' => $variant->optionValues->modelKeys(),
                'isAvailable' => $inStock->contains($variant->id),
            ])->values()->all(),
        ];
    }

    /** @return array{name: string, tiers: list<array{quantity: int, percentage: string}>, minimum: int}|null What a member of a customer group gets. */
    public function terms(Product $product): ?array
    {
        return $this->terms->name() === null || $product->is_gift_card ? null : [
            'name' => $this->terms->name(),
            'tiers' => $this->terms->tiers($product),
            'minimum' => $this->terms->minimumQuantity($product),
        ];
    }

    /** @return BaseCollection<int, ProductVariant> */
    private function onSale(Product $product): BaseCollection
    {
        return $product->variants->whereNotNull('price');
    }

    /**
     * The options, with only the values that can be bought.
     *
     * @param  BaseCollection<int, ProductVariant>  $variants
     * @return BaseCollection<int, array{id: int, name: string, hasSwatches: bool, values: list<array<string, mixed>>}>
     */
    private function options(Product $product, BaseCollection $variants): BaseCollection
    {
        $valueIds = $variants->flatMap->optionValues->pluck('id');

        return $product->options->map(fn (ProductOption $option): array => [
            'id' => $option->id,
            'name' => $option->name,
            'hasSwatches' => $option->has_swatches,
            'values' => $option->values->whereIn('id', $valueIds)
                ->map(fn (ProductOptionValue $value): array => $value->only(['id', 'name', 'code', 'swatch']))->values()->all(),
        ]);
    }

    /** @return array{id: int, url: string, alt: string, valueId: ?int}|null */
    private function photo(?ProductPhoto $photo): ?array
    {
        return $photo ? [
            'id' => $photo->id,
            'url' => $this->files->url($photo->path),
            'alt' => $photo->alt,
            'valueId' => $photo->product_option_value_id,
        ] : null;
    }
}
