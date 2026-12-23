<?php

namespace Modules\Catalog\Tests;

use Modules\Catalog\DTOs\OptionData;
use Modules\Catalog\DTOs\OptionValueData;
use Modules\Catalog\DTOs\ProductData;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\OptionService;
use Modules\Catalog\Services\ProductService;

/**
 * Products with variants, for any module's tests.
 */
trait CreatesProducts
{
    /** @param  array<string, list<string>>  $options  Value names by option name. */
    private function product(array $options = []): Product
    {
        $product = app(ProductService::class)->create(new ProductData('Bone Silk', null, ProductStatus::Draft, 'PB-BS', [], []));

        app(OptionService::class)->update($product, array_map(
            fn (string $name, array $values): OptionData => new OptionData(null, $name, false, array_map(
                fn (string $value): OptionValueData => new OptionValueData(null, $value, null, null),
                $values,
            )),
            array_keys($options),
            $options,
        ));

        return $product->refresh();
    }
}
