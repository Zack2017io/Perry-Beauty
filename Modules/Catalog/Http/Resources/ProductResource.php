<?php

namespace Modules\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductOption;
use Modules\Catalog\Models\ProductPhoto;
use Modules\Core\Services\PublicFiles;

/**
 * Everything the product editor shows. Field names match what its forms send back.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'name', 'description', 'status', 'sku_prefix', 'specifications', 'is_gift_card']),
            'collection_ids' => $this->collections->pluck('id')->all(),
            'options' => $this->options->map(fn (ProductOption $option): array => [
                ...$option->only(['id', 'name', 'has_swatches']),
                'values' => $option->values->map->only(['id', 'name', 'code', 'swatch'])->all(),
            ])->all(),
            'variants' => $this->variants->map->only(['id', 'title', 'sku', 'price', 'prices'])->all(),
            'photos' => $this->photos->map(fn (ProductPhoto $photo): array => [
                ...$photo->only(['id', 'alt', 'product_option_value_id']),
                'url' => app(PublicFiles::class)->url($photo->path),
            ])->all(),
        ];
    }
}
