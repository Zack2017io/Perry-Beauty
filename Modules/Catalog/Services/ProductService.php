<?php

namespace Modules\Catalog\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\DTOs\ProductData;
use Modules\Catalog\Models\Product;
use Modules\Core\Models\AuditEvent;

class ProductService
{
    public function __construct(private readonly VariantSync $variantSync) {}

    public function create(ProductData $data): Product
    {
        return DB::transaction(function () use ($data): Product {
            $product = new Product;
            $this->save($product, $data);
            $this->variantSync->createDefault($product);

            AuditEvent::record('product.created', $product, ['after' => $this->snapshot($product)]);

            return $product;
        });
    }

    public function update(Product $product, ProductData $data): void
    {
        DB::transaction(function () use ($product, $data): void {
            $before = $this->snapshot($product);
            $this->save($product, $data);

            AuditEvent::record('product.updated', $product, ['before' => $before, 'after' => $this->snapshot($product)]);
        });
    }

    private function save(Product $product, ProductData $data): void
    {
        $product->fill([
            'name' => $data->name,
            'description' => $data->description,
            'status' => $data->status,
            'sku_prefix' => $data->skuPrefix,
            'specifications' => $data->specifications,
            'is_gift_card' => $data->isGiftCard,
        ])->save();

        $product->collections()->sync($data->collectionIds);
    }

    /** @return array<string, mixed> */
    private function snapshot(Product $product): array
    {
        return [
            ...$product->only(['name', 'description', 'status', 'sku_prefix', 'specifications', 'is_gift_card']),
            'collections' => $product->collections()->orderBy('name')->pluck('name')->all(),
        ];
    }
}
