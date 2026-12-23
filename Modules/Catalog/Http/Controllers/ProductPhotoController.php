<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Catalog\Http\Requests\PhotoUploadRequest;
use Modules\Catalog\Http\Requests\ProductPhotosRequest;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductPhoto;
use Modules\Catalog\Services\PhotoService;
use Modules\Core\Services\Notify;

class ProductPhotoController
{
    public function __construct(private readonly PhotoService $photoService) {}

    public function store(PhotoUploadRequest $request, Product $product): RedirectResponse
    {
        $this->photoService->add($product, $request->file('photos'));
        Notify::success('Photos added.');

        return to_route('admin.products.edit', $product);
    }

    public function update(ProductPhotosRequest $request, Product $product): RedirectResponse
    {
        $this->photoService->update($product, array_values($request->validated('photos')));
        Notify::success('Photos saved.');

        return to_route('admin.products.edit', $product);
    }

    public function destroy(Product $product, ProductPhoto $photo): RedirectResponse
    {
        $this->photoService->delete($photo);
        Notify::success('Photo deleted.');

        return to_route('admin.products.edit', $product);
    }
}
