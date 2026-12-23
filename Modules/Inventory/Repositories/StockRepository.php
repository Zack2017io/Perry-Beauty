<?php

namespace Modules\Inventory\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Support\Like;
use Modules\Inventory\Models\StockLevel;

class StockRepository
{
    public function __construct(private readonly StoreSettings $settings) {}

    /** @return LengthAwarePaginator<int, ProductVariant> Each variant has a "total_on_hand". */
    public function paginate(string $search, bool $lowOnly): LengthAwarePaginator
    {
        return ProductVariant::query()
            ->with('product:id,name')
            ->whereRelation('product', 'is_gift_card', false)
            ->select('product_variants.*')
            ->selectSub($this->totalOnHand(), 'total_on_hand')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('sku', Like::contains($search))
                ->orWhereHas('product', fn (Builder $product) => $product->whereLike('name', Like::contains($search)))))
            ->when($lowOnly, $this->onlyLow(...))
            ->orderBy('product_id')->orderBy('position')->orderBy('id')
            ->paginate(50)->withQueryString();
    }

    public function countLow(): int
    {
        return ProductVariant::query()->tap($this->onlyLow(...))->count();
    }

    /**
     * @param  list<int>  $variantIds
     * @return Collection<int, Collection<int, int>> Quantity by variant, then by location.
     */
    public function onHandByLocation(array $variantIds): Collection
    {
        return StockLevel::query()->whereIn('product_variant_id', $variantIds)->get()
            ->groupBy('product_variant_id')->map->pluck('on_hand', 'stock_location_id');
    }

    /** @return Builder<StockLevel> The ids of variants with stock, for use inside another query. */
    public function inStockIds(): Builder
    {
        return StockLevel::query()->where('on_hand', '>', 0)->select('product_variant_id');
    }

    /**
     * @param  Collection<int, int>  $variantIds
     * @return Collection<int, int> Quantity by variant. Variants without stock may be missing.
     */
    public function totals(Collection $variantIds): Collection
    {
        return StockLevel::query()->whereIn('product_variant_id', $variantIds)->groupBy('product_variant_id')
            ->selectRaw('product_variant_id, sum(on_hand) as total')->pluck('total', 'product_variant_id')->map(fn (int|string $total): int => (int) $total);
    }

    public function onHand(ProductVariant $variant): int
    {
        return (int) StockLevel::query()->where('product_variant_id', $variant->id)->sum('on_hand');
    }

    /**
     * Only variants that are on sale can run low.
     *
     * @param  Builder<ProductVariant>  $query
     */
    private function onlyLow(Builder $query): void
    {
        $query->whereNotNull('price')
            ->whereRelation('product', fn (Builder $product) => $product->where(['status' => ProductStatus::Active, 'is_gift_card' => false]))
            ->where($this->totalOnHand(), '<=', $this->settings->get('low_stock_threshold'));
    }

    /** @return Builder<StockLevel> */
    private function totalOnHand(): Builder
    {
        return StockLevel::query()->selectRaw('coalesce(sum(on_hand), 0)')->whereColumn('product_variant_id', 'product_variants.id');
    }
}
