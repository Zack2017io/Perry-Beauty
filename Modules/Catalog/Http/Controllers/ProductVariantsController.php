<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Catalog\Http\Requests\ProductVariantsRequest;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\VariantService;
use Modules\Core\Services\Notify;

class ProductVariantsController
{
    public function __invoke(ProductVariantsRequest $request, Product $product, VariantService $variants): RedirectResponse
    {
        $variants->update($product, $request->rows());
        Notify::success('Prices and SKUs saved.');

        return to_route('admin.products.edit', $product);
    }
}
