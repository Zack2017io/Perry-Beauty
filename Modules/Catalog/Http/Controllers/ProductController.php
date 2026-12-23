<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Enums\CatalogPermission;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Http\Requests\ProductRequest;
use Modules\Catalog\Http\Resources\ProductResource;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\ProductService;
use Modules\Core\Services\Notify;
use Modules\Core\Services\PublicFiles;
use Modules\Core\Services\StoreSettings;

class ProductController
{
    public function __construct(private readonly ProductService $productService) {}

    public function index(Request $request, PublicFiles $files): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->enum('status', ProductStatus::class);

        return Inertia::render('admin/products/Index', [
            'filters' => ['search' => $search, 'status' => $status],
            'products' => Product::query()
                ->when($search !== '', fn ($query) => $query->search($search))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->with('photos')->withCount('variants')
                ->latest('id')->paginate(25)->withQueryString()
                ->through(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'status' => $product->status,
                    'variantCount' => $product->variants_count,
                    'photoUrl' => $files->url($product->photos->first()?->path),
                    'canUpdate' => $request->user()->can(CatalogPermission::ManageProducts),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/products/Create', ['collections' => $this->collections()]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create($request->toData());
        Notify::success("{$product->name} was added. Now add its options, prices and photos.");

        return to_route('admin.products.edit', $product);
    }

    public function edit(Product $product, StoreSettings $settings): Response
    {
        return Inertia::render('admin/products/Edit', [
            'product' => ProductResource::make($product->load('collections', 'options.values', 'variants', 'photos'))->resolve(),
            'collections' => $this->collections(),
            'exchangeRates' => $settings->exchangeRates(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->productService->update($product, $request->toData());
        Notify::success('Product details saved.');

        return to_route('admin.products.edit', $product);
    }

    /** @return list<array{id: int, name: string}> */
    private function collections(): array
    {
        return Collection::query()->orderBy('name')->get(['id', 'name'])->toArray();
    }
}
