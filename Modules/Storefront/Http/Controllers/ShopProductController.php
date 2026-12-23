<?php

namespace Modules\Storefront\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Models\Collection;
use Modules\Storefront\DTOs\ProductFilters;
use Modules\Storefront\Repositories\ShopProducts;
use Modules\Storefront\Services\CollectionPresenter;
use Modules\Storefront\Services\OptionGuide;
use Modules\Storefront\Services\ProductPresenter;

class ShopProductController
{
    private const SUGGESTIONS = 6;

    private const RELATED = 4;

    public function __construct(
        private readonly CollectionPresenter $collections,
        private readonly OptionGuide $optionGuide,
        private readonly ProductPresenter $presenter,
        private readonly ShopProducts $products,
    ) {}

    public function index(Request $request): Response
    {
        return $this->listing($request, null);
    }

    public function collections(): Response
    {
        return Inertia::render('shop/Collections', ['collections' => $this->collections->visible()]);
    }

    public function collection(Request $request, string $slug): Response
    {
        return $this->listing($request, Collection::query()->where('slug', $slug)->where('is_visible', true)->firstOrFail());
    }

    public function show(string $slug): Response
    {
        $product = $this->products->findOrFail($slug);

        return Inertia::render('shop/Product', [
            'product' => $this->presenter->details($product),
            'related' => $this->presenter->cards($this->products->related($product, self::RELATED)),
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $term = ProductFilters::text($request->query('term'));

        return response()->json($term === '' ? [] : $this->presenter->cards($this->products->suggestions($term, self::SUGGESTIONS)));
    }

    private function listing(Request $request, ?Collection $collection): Response
    {
        $filters = ProductFilters::fromRequest($request, $collection?->id);
        $page = $this->products->paginate($filters);

        return Inertia::render('shop/Products', [
            'collection' => $collection ? $this->collections->present($collection) : null,
            'filters' => $filters,
            'options' => $this->optionGuide->all($collection?->id),
            'total' => $page->total(),
            'products' => [
                'data' => $this->presenter->cards($page->getCollection()),
                'prev_page_url' => $page->previousPageUrl(),
                'next_page_url' => $page->nextPageUrl(),
            ],
        ]);
    }
}
