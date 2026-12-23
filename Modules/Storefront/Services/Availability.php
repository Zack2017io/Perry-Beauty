<?php

namespace Modules\Storefront\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\ModuleSwitches;
use Modules\Inventory\Repositories\StockRepository;

/**
 * Which variants can be bought. A store that does not track stock can always sell, and gift cards never run out.
 */
class Availability
{
    public function __construct(
        private readonly ModuleSwitches $modules,
        private readonly StockRepository $stock,
    ) {}

    /** @param  Builder<ProductVariant>  $variants */
    public function onlyInStock(Builder $variants): void
    {
        if ($this->isTracked()) {
            $variants->where(fn (Builder $query) => $query->whereIn('product_variants.id', $this->stock->inStockIds())->orWhereRelation('product', 'is_gift_card', true));
        }
    }

    public function isTracked(): bool
    {
        return $this->modules->isEnabled('inventory');
    }

    /**
     * How many of each variant can be bought.
     *
     * @param  Collection<int, int>  $variantIds
     * @return Collection<int, int>
     */
    public function quantities(Collection $variantIds): Collection
    {
        if (! $this->isTracked()) {
            return $variantIds->mapWithKeys(fn (int $id): array => [$id => PHP_INT_MAX]);
        }

        $giftCards = ProductVariant::query()->whereKey($variantIds)->whereRelation('product', 'is_gift_card', true)->pluck('id');
        $totals = $this->stock->totals($variantIds);

        return $variantIds->mapWithKeys(fn (int $id): array => [$id => $giftCards->contains($id) ? PHP_INT_MAX : $totals->get($id, 0)]);
    }

    /**
     * @param  Collection<int, int>  $variantIds
     * @return Collection<int, int>
     */
    public function inStock(Collection $variantIds): Collection
    {
        return ProductVariant::query()->whereKey($variantIds)->tap($this->onlyInStock(...))->pluck('id');
    }
}
