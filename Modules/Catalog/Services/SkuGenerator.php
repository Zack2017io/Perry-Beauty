<?php

namespace Modules\Catalog\Services;

use Illuminate\Support\Str;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductOptionValue;
use Modules\Catalog\Models\ProductVariant;

class SkuGenerator
{
    /**
     * Joins the product's prefix and each value's code, for example PB-BS-28-1B.
     *
     * @param  list<ProductOptionValue>  $values
     */
    public function generate(Product $product, array $values): string
    {
        $parts = array_map(fn (ProductOptionValue $value): string => $this->clean($value->code ?: $value->name), $values);
        $base = Str::limit(implode('-', array_filter([$product->sku_prefix, ...$parts], strlen(...))), 58, '');
        $sku = $base;

        for ($number = 2; ProductVariant::query()->where('sku', $sku)->exists(); $number++) {
            $sku = "{$base}-{$number}";
        }

        return $sku;
    }

    private function clean(string $text): string
    {
        return Str::upper(Str::slug($text));
    }
}
