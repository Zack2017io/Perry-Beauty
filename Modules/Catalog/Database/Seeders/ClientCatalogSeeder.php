<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\DTOs\OptionData;
use Modules\Catalog\DTOs\OptionValueData;
use Modules\Catalog\DTOs\ProductData;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\OptionService;
use Modules\Catalog\Services\ProductService;

/**
 * The collections, lengths and pack details Perri Beauty confirmed. Shades, prices and photos are
 * left out until the client provides them, so the products start as drafts.
 */
class ClientCatalogSeeder extends Seeder
{
    private const COLLECTIONS = [
        ['French Luxe', 'French curl braiding hair', 'PB-FL', [14, 18, 24]],
        ['Bone Silk', 'Bone straight braiding hair', 'PB-BS', [22, 28]],
        ['Pony Luxe', 'Pony curl braiding hair', 'PB-PL', [14, 18, 24]],
    ];

    public function run(ProductService $products, OptionService $options): void
    {
        foreach (self::COLLECTIONS as [$name, $description, $prefix, $lengths]) {
            if (Product::query()->where('sku_prefix', $prefix)->exists()) {
                continue;
            }

            $collection = Collection::query()->firstOrCreate(['name' => $name], ['description' => $description]);
            $product = $products->create($this->productData($name, $description, $prefix, $collection));
            $options->update($product, [$this->lengthOption($lengths)]);
        }
    }

    private function productData(string $name, string $description, string $prefix, Collection $collection): ProductData
    {
        return new ProductData(
            name: "{$name} braiding hair",
            description: $description,
            status: ProductStatus::Draft,
            skuPrefix: $prefix,
            specifications: [['name' => 'Weight', 'value' => '150g'], ['name' => 'Material', 'value' => 'Synthetic']],
            collectionIds: [$collection->id],
        );
    }

    /** @param  list<int>  $lengths */
    private function lengthOption(array $lengths): OptionData
    {
        return new OptionData(null, 'Length', false, array_map(
            fn (int $length): OptionValueData => new OptionValueData(null, "{$length} inches", (string) $length, null),
            $lengths,
        ));
    }
}
