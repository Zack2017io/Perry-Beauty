<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Http\Requests\CollectionRequest;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Services\CollectionService;
use Modules\Core\Services\Notify;
use Modules\Core\Services\PublicFiles;

class CollectionController
{
    public function __construct(
        private readonly CollectionService $collectionService,
        private readonly PublicFiles $files,
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/collections/Index', [
            'collections' => Collection::query()->withCount('products')->orderBy('name')->get()->map(fn (Collection $collection): array => [
                'id' => $collection->id,
                'name' => $collection->name,
                'isVisible' => $collection->is_visible,
                'productCount' => $collection->products_count,
                'photoUrl' => $this->files->url($collection->photo_path),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/collections/Form', ['collection' => null]);
    }

    public function store(CollectionRequest $request): RedirectResponse
    {
        return $this->save(new Collection, $request);
    }

    public function edit(Collection $collection): Response
    {
        return Inertia::render('admin/collections/Form', [
            'collection' => [
                ...$collection->only(['id', 'name', 'description', 'is_visible']),
                'photoUrl' => $this->files->url($collection->photo_path),
            ],
        ]);
    }

    public function update(CollectionRequest $request, Collection $collection): RedirectResponse
    {
        return $this->save($collection, $request);
    }

    public function destroy(Collection $collection): RedirectResponse
    {
        $this->collectionService->delete($collection);
        Notify::success("The {$collection->name} collection was deleted. Its products are still there.");

        return to_route('admin.collections.index');
    }

    private function save(Collection $collection, CollectionRequest $request): RedirectResponse
    {
        $this->collectionService->save($collection, $request->toData());
        Notify::success("The {$collection->name} collection was saved.");

        return to_route('admin.collections.index');
    }
}
