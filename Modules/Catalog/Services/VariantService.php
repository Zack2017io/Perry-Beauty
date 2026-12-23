<?php

namespace Modules\Catalog\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Models\AuditEvent;

class VariantService
{
    /** @param  list<array{id: int, sku: string, price: ?string}>  $rows */
    public function update(Product $product, array $rows): void
    {
        DB::transaction(function () use ($product, $rows): void {
            $changed = $this->changedVariants($product, $rows);

            // Frees the old SKUs first, so two variants can swap theirs.
            ProductVariant::query()->whereKey(array_column($changed, 'id'))->update(['sku' => DB::raw("'~' || id")]);

            foreach ($changed as $variant) {
                $this->saveWithAudit($variant);
            }
        });
    }

    /**
     * @param  list<array{id: int, sku: string, price: ?string}>  $rows
     * @return list<ProductVariant>
     */
    private function changedVariants(Product $product, array $rows): array
    {
        $variants = $product->variants()->get()->keyBy('id');

        return collect($rows)
            ->map(fn (array $row): ProductVariant => $variants[$row['id']]->fill(['sku' => $row['sku'], 'price' => $row['price']]))
            ->filter->isDirty()->values()->all();
    }

    private function saveWithAudit(ProductVariant $variant): void
    {
        $before = ['sku' => $variant->getOriginal('sku'), 'price' => $variant->getOriginal('price')];

        ProductVariant::query()->whereKey($variant->id)->update($variant->only(['sku', 'price']));

        AuditEvent::record('variant.updated', $variant, ['before' => $before, 'after' => $variant->only(['sku', 'price'])]);
    }
}
