<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Core\Models\HasSlug;
use Modules\Core\Support\Like;

#[Fillable(['name', 'description', 'status', 'sku_prefix', 'specifications', 'is_gift_card'])]
class Product extends Model
{
    use HasSlug;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => ProductStatus::class, 'specifications' => 'array', 'is_gift_card' => 'boolean'];
    }

    /** @return BelongsToMany<Collection, $this> */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class);
    }

    /** @return HasMany<ProductOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position');
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->chaperone()->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<ProductPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('position')->orderBy('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereLike('name', Like::contains($term))
            ->orWhereHas('variants', fn (Builder $variants) => $variants->whereLike('sku', Like::contains($term))));
    }
}
