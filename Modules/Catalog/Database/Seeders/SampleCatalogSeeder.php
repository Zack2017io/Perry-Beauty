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
 * Perri Beauty's collections and lengths, for local development only. Shades and prices are
 * placeholders until the client confirms them, so the products stay drafts.
 */
class SampleCatalogSeeder extends Seeder
{
    private const COLLECTIONS = [
        ['French Luxe', 'French curl braiding hair', 'PB-FL', [14, 18, 24]],
        ['Bone Silk', 'Bone straight braiding hair', 'PB-BS', [22, 28]],
        ['Pony Luxe', 'Pony curl braiding hair', 'PB-PL', [14, 18, 24]],
    ];

    private const SHADES = ['1' => ['Jet black (sample)', '#0B0B0C'], '1B' => ['Natural black (sample)', '#1C1715'], '4' => ['Dark brown (sample)', '#3B2417'], '27' => ['Honey blonde (sample)', '#B5803F']];

    public function run(ProductService $products, OptionService $options): void
    {
        if (app()->isProduction()) {
            $this->command->error('Sample products are not for production.');

            return;
        }

        foreach (self::COLLECTIONS as [$name, $description, $prefix, $lengths]) {
            if (Product::query()->where('sku_prefix', $prefix)->exists()) {
                continue;
            }

            $collection = Collection::query()->firstOrCreate(['name' => $name], ['description' => $description]);
            $product = $products->create($this->productData($name, $description, $prefix, $collection));
            $options->update($product, [$this->lengthOption($lengths), $this->shadeOption()]);
            $product->variants()->update(['price' => '10.00']);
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

    private function shadeOption(): OptionData
    {
        return new OptionData(null, 'Shade', true, array_map(
            fn (int|string $code): OptionValueData => new OptionValueData(null, self::SHADES[$code][0], (string) $code, self::SHADES[$code][1]),
            array_keys(self::SHADES),
        ));
    }
}
