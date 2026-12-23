<?php

namespace Modules\Storefront\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\ModuleSwitches;
use Modules\Inventory\Repositories\StockRepository;

/**
 * Which variants can be bought. A store that does not track stock can always sell.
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
            $variants->whereIn('product_variants.id', $this->stock->inStockIds());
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
        $totals = $this->isTracked() ? $this->stock->totals($variantIds) : null;

        return $variantIds->mapWithKeys(fn (int $id): array => [$id => $totals ? $totals->get($id, 0) : PHP_INT_MAX]);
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
