<?php

namespace Modules\Storefront\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductOptionValue;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Support\Like;
use Modules\Storefront\DTOs\ProductFilters;
use Modules\Storefront\Services\Availability;
use Modules\Storefront\Services\ShopCurrency;

/**
 * Products shoppers may see: active, with at least one price.
 */
class ShopProducts
{
    private const PER_PAGE = 24;

    public function __construct(
        private readonly Availability $availability,
        private readonly ShopCurrency $currency,
    ) {}

    /** @return LengthAwarePaginator<int, Product> */
    public function paginate(ProductFilters $filters): LengthAwarePaginator
    {
        $matching = fn (Builder $variants) => $this->matchVariants($variants, $filters);

        return $this->query()
            ->when($filters->collectionId, fn (Builder $query, int $id) => $query->whereRelation('collections', 'collections.id', $id))
            ->when($filters->search !== '', fn (Builder $query) => $this->search($query, $filters->search))
            ->whereHas('variants', $matching)
            ->withMin(['variants as lowest_price' => $matching], $this->currency->priceColumn())
            ->orderBy(...$filters->sort->order())->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();
    }

    /** @return Collection<int, Product> */
    public function newest(int $limit, ?int $collectionId = null): Collection
    {
        return $this->query()
            ->when($collectionId, fn (Builder $query, int $id) => $query->whereRelation('collections', 'collections.id', $id))
            ->latest('id')->limit($limit)->get();
    }

    /** @return Collection<int, Product> */
    public function suggestions(string $term, int $limit): Collection
    {
        return $this->search($this->query(), $term)->orderBy('name')->limit($limit)->get();
    }

    /** @return Collection<int, Product> Others from the same collections. */
    public function related(Product $product, int $limit): Collection
    {
        return $this->query()->whereKeyNot($product->id)
            ->whereHas('collections', fn (Builder $query) => $query->whereKey($product->collections->modelKeys())->where('is_visible', true))
            ->latest('id')->limit($limit)->get();
    }

    public function findOrFail(string $slug): Product
    {
        return $this->query()->where('slug', $slug)->firstOrFail();
    }

    /** @return Collection<int, ProductOptionValue> Every option value that is on sale, with its option. */
    public function optionValues(?int $collectionId = null): Collection
    {
        return ProductOptionValue::query()->with('option')
            ->whereHas('variants', fn (Builder $variants) => $variants->whereNotNull('price')
                ->whereHas('product', fn (Builder $product) => $product->where('status', ProductStatus::Active)
                    ->when($collectionId, fn (Builder $query, int $id) => $query->whereRelation('collections', 'collections.id', $id))))
            ->orderBy('id')->get();
    }

    /** @return Builder<Product> */
    private function query(): Builder
    {
        return Product::query()->where('status', ProductStatus::Active)
            ->whereHas('variants', fn (Builder $variants) => $variants->whereNotNull('price'));
    }

    /**
     * Finds products by name, SKU, or a value such as a shade.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $query) => $query->search($term)
            ->orWhereHas('options.values', fn (Builder $values) => $values->whereLike('name', Like::contains($term))));
    }

    /**
     * One variant must meet every choice, so "28 inches" and "black" never match two different ones.
     *
     * @param  Builder<ProductVariant>  $variants
     */
    private function matchVariants(Builder $variants, ProductFilters $filters): void
    {
        $variants->whereNotNull('price')
            ->when($filters->minPrice !== null, fn (Builder $query) => $query->where($this->currency->priceColumn(), '>=', $filters->minPrice))
            ->when($filters->maxPrice !== null, fn (Builder $query) => $query->where($this->currency->priceColumn(), '<=', $filters->maxPrice))
            ->when($filters->inStock, $this->availability->onlyInStock(...));

        foreach ($filters->valuesByOption() as $option => $values) {
            $variants->whereHas('optionValues', fn (Builder $query) => $query
                ->whereIn('product_option_values.name', $values)->whereRelation('option', 'name', (string) $option));
        }
    }
}
