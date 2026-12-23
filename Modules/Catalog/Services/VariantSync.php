<?php

namespace Modules\Catalog\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductOption;
use Modules\Catalog\Models\ProductOptionValue;
use Modules\Catalog\Models\ProductVariant;

/**
 * Keeps exactly one variant for each combination of option values, without losing the SKU and
 * price of combinations that still exist.
 */
class VariantSync
{
    public function __construct(private readonly SkuGenerator $skuGenerator) {}

    /** A product without options has a single variant. */
    public function createDefault(Product $product): void
    {
        $this->sync($product, new Collection, []);
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants  Loaded with their values before the options changed.
     * @param  list<int>  $previousOptionIds
     */
    public function sync(Product $product, Collection $variants, array $previousOptionIds): void
    {
        $options = $product->options()->with('values')->get();
        $wanted = $this->combinations($options);

        foreach ($variants as $variant) {
            $key = $this->keyAfterChange($variant, $options, $previousOptionIds);

            if ($key !== null && isset($wanted[$key])) {
                $this->replacePlainSku($product, $variant, $wanted[$key]['values']);
                $this->save($variant, $wanted[$key]);
                unset($wanted[$key]);
            } else {
                $variant->delete();
            }
        }

        foreach ($wanted as $combination) {
            $variant = $product->variants()->make(['sku' => $this->skuGenerator->generate($product, $combination['values'])]);
            $this->save($variant, $combination);
        }
    }

    /**
     * The automatic SKU of a product without options is just the prefix, which stops being clear
     * once there are options. A SKU someone typed is never changed.
     *
     * @param  list<ProductOptionValue>  $values
     */
    private function replacePlainSku(Product $product, ProductVariant $variant, array $values): void
    {
        if ($values && $variant->sku === $product->sku_prefix) {
            $variant->sku = $this->skuGenerator->generate($product, $values);
        }
    }

    /**
     * @param  Collection<int, ProductOption>  $options
     * @return array<string, array{values: list<ProductOptionValue>, position: int}>
     */
    private function combinations(Collection $options): array
    {
        $combinations = [];

        foreach (Arr::crossJoin(...$options->map(fn (ProductOption $option): array => $option->values->all())->all()) as $position => $values) {
            $combinations[$this->key(array_column($values, 'id'))] = ['values' => $values, 'position' => $position];
        }

        return $combinations;
    }

    /**
     * The combination an existing variant now stands for, or null if one of its values was removed.
     * When an option is new, existing variants take its first value.
     *
     * @param  Collection<int, ProductOption>  $options
     * @param  list<int>  $previousOptionIds
     */
    private function keyAfterChange(ProductVariant $variant, Collection $options, array $previousOptionIds): ?string
    {
        $ids = [];

        foreach ($options as $option) {
            $value = in_array($option->id, $previousOptionIds, true)
                ? $option->values->find($variant->optionValues->firstWhere('product_option_id', $option->id))
                : $option->values->first();

            if (! $value) {
                return null;
            }

            $ids[] = $value->id;
        }

        return $this->key($ids);
    }

    /** @param  list<int>  $valueIds */
    private function key(array $valueIds): string
    {
        return 'values:'.implode('-', $valueIds);
    }

    /** @param  array{values: list<ProductOptionValue>, position: int}  $combination */
    private function save(ProductVariant $variant, array $combination): void
    {
        $variant->fill([
            'title' => implode(' / ', array_column($combination['values'], 'name')) ?: 'Default',
            'position' => $combination['position'],
        ])->save();

        $variant->optionValues()->sync(array_column($combination['values'], 'id'));
    }
}
