<?php

namespace Modules\Storefront\Services;

use Modules\Catalog\Models\Collection;
use Modules\Core\Services\PublicFiles;

class CollectionPresenter
{
    public function __construct(private readonly PublicFiles $files) {}

    /** @return list<array<string, mixed>> */
    public function visible(): array
    {
        return Collection::query()->where('is_visible', true)->orderBy('name')->get()->map($this->present(...))->all();
    }

    /** @return array<string, mixed> */
    public function present(Collection $collection): array
    {
        return [...$collection->only(['id', 'name', 'slug', 'description']), 'photoUrl' => $this->files->url($collection->photo_path)];
    }
}
