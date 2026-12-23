<?php

namespace Modules\Storefront\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Storefront\Models\Page;
use Modules\Storefront\Services\HomePage;
use Modules\Storefront\Services\OptionGuide;

class ShopController
{
    public function home(HomePage $homePage): Response
    {
        return Inertia::render('shop/Home', ['sections' => $homePage->sections()]);
    }

    public function shades(OptionGuide $optionGuide): Response
    {
        return Inertia::render('shop/Shades', ['options' => $optionGuide->shades()]);
    }

    public function page(string $slug): Response
    {
        $page = Page::query()->where('slug', $slug)->where('is_visible', true)->firstOrFail();

        return Inertia::render('shop/Page', ['title' => $page->title, 'html' => $page->html()]);
    }
}
