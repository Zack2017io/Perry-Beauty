<?php

namespace Modules\Catalog\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\DTOs\OptionData;
use Modules\Catalog\DTOs\OptionValueData;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductOption;
use Modules\Core\Models\AuditEvent;

class OptionService
{
    public function __construct(private readonly VariantSync $variantSync) {}

    /** @param  list<OptionData>  $options */
    public function update(Product $product, array $options): void
    {
        DB::transaction(function () use ($product, $options): void {
            // Two people saving at once would otherwise create the same variants twice.
            Product::query()->whereKey($product->id)->lockForUpdate()->first();

            $before = $this->snapshot($product);
            $variants = $product->variants()->with('optionValues')->get();
            $previousOptionIds = $product->options()->pluck('id')->all();

            $this->saveOptions($product, $options);
            $this->variantSync->sync($product, $variants, $previousOptionIds);

            AuditEvent::record('product.options_updated', $product, ['before' => $before, 'after' => $this->snapshot($product)]);
        });
    }

    /** @param  list<OptionData>  $options */
    private function saveOptions(Product $product, array $options): void
    {
        $product->options()->whereKeyNot(array_filter(array_column($options, 'id')))->delete();

        foreach ($options as $position => $data) {
            $option = $data->id ? $product->options()->findOrFail($data->id) : $product->options()->make();
            $option->fill(['name' => $data->name, 'has_swatches' => $data->hasSwatches, 'position' => $position])->save();

            $this->saveValues($option, $data->values);
        }
    }

    /** @param  list<OptionValueData>  $values */
    private function saveValues(ProductOption $option, array $values): void
    {
        $option->values()->whereKeyNot(array_filter(array_column($values, 'id')))->delete();

        foreach ($values as $position => $data) {
            $value = $data->id ? $option->values()->findOrFail($data->id) : $option->values()->make();
            $value->fill([
                'name' => $data->name,
                'code' => $data->code,
                'swatch' => $option->has_swatches ? $data->swatch : null,
                'position' => $position,
            ])->save();
        }
    }

    /** @return array<string, list<string>> */
    private function snapshot(Product $product): array
    {
        /** @var Collection<int, ProductOption> $options */
        $options = $product->options()->with('values')->get();

        return $options->mapWithKeys(fn (ProductOption $option): array => [$option->name => $option->values->pluck('name')->all()])->all();
    }
}
