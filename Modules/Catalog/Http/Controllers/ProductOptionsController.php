<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Catalog\Http\Requests\ProductOptionsRequest;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\OptionService;
use Modules\Core\Services\Notify;

class ProductOptionsController
{
    public function __invoke(ProductOptionsRequest $request, Product $product, OptionService $options): RedirectResponse
    {
        $options->update($product, $request->toData());
        Notify::success("Options saved. This product has {$product->variants()->count()} variants.");

        return to_route('admin.products.edit', $product);
    }
}
