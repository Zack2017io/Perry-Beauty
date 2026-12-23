<?php

namespace Modules\Groups\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;
use Modules\Storefront\DTOs\ProductFilters;
use Modules\Storefront\Repositories\ShopProducts;
use Modules\Storefront\Services\Availability;
use Modules\Storefront\Services\BuyerTerms;
use Modules\Storefront\Services\ProductPresenter;
use Modules\Storefront\Services\ShopCurrency;

/**
 * Every length and shade on one page, for members who order many at once.
 */
class OrderFormController
{
    public function __invoke(
        Request $request, Availability $availability, BuyerTerms $terms, ProductPresenter $presenter, ShopCurrency $currency, ShopProducts $products,
    ): Response {
        abort_if($terms->name() === null, 404);
        $page = $products->paginate(ProductFilters::fromRequest($request, null));
        $page->load(['variants' => fn ($variants) => $variants->whereNotNull('price')]);
        $available = $availability->quantities($page->getCollection()->flatMap->variants->pluck('id'));

        return Inertia::render('shop/account/OrderForm', [
            'search' => $request->string('search')->toString(),
            'products' => $page->through(fn (Product $product): array => [
                ...$product->only(['id', 'name', 'slug']),
                'terms' => $presenter->terms($product),
                'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                    ...$variant->only(['id', 'title', 'sku']),
                    'price' => $currency->price($variant),
                    'isAvailable' => $available[$variant->id] > 0,
                ])->all(),
            ]),
        ]);
    }
}
