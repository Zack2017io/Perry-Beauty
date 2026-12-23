<?php

namespace Modules\Storefront\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Models\Setting;
use Modules\Core\Services\StoreSettings;
use Modules\Inventory\Enums\StockReason;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Services\StockService;
use Modules\Storefront\Database\Seeders\ClientStorefrontSeeder;
use Modules\Storefront\Enums\SectionType;
use Modules\Storefront\Models\HomeSection;
use Modules\Storefront\Models\Page;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    /** An active product: 22 Black costs 20, 28 Black costs 30, 22 Brown and 28 Brown have no price. */
    private function productOnSale(): Product
    {
        $product = $this->product(['Length' => ['22', '28'], 'Shade' => ['Black', 'Brown']]);
        $product->update(['status' => ProductStatus::Active]);
        $product->options()->where('name', 'Shade')->update(['has_swatches' => true]);
        $product->variants()->where('title', '22 / Black')->update(['price' => 20]);
        $product->variants()->where('title', '28 / Black')->update(['price' => 30]);

        return $product;
    }

    private function stock(Product $product, string $title): void
    {
        $location = StockLocation::query()->firstOrCreate(['name' => 'Shop']);
        app(StockService::class)->adjust($product->variants()->where('title', $title)->sole(), $location, StockReason::Received, 5);
    }

    private function assertFound(int $count, string $query): void
    {
        $this->get("/products?{$query}")->assertOk()->assertInertia(fn ($page) => $page->has('products.data', $count, null)->where('total', $count));
    }

    public function test_an_empty_store_shows_nothing_made_up(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('shop/Home')
            ->has('sections', 0)->has('shop.menus.header', 0)->has('shop.menus.footer', 0)->where('shop.announcement', null));

        foreach (['/products', '/collections', '/shades'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_only_active_products_with_a_price_are_shown(): void
    {
        $product = $this->productOnSale();
        $this->assertFound(1, '');
        $this->get("/products/{$product->slug}")->assertOk();

        $product->update(['status' => ProductStatus::Draft]);
        $this->assertFound(0, '');
        $this->get("/products/{$product->slug}")->assertNotFound();
        $this->getJson('/search/suggestions?term=bone')->assertExactJson([]);

        $product->update(['status' => ProductStatus::Active]);
        $product->variants()->update(['price' => null]);
        $this->assertFound(0, '');
        $this->get("/products/{$product->slug}")->assertNotFound();
    }

    public function test_the_product_page_offers_only_what_can_be_bought(): void
    {
        $product = $this->productOnSale();
        $this->stock($product, '28 / Black');

        $this->get("/products/{$product->slug}")->assertInertia(fn ($page) => $page
            ->has('product.variants', 2)
            ->where('product.variants.0.isAvailable', false)
            ->where('product.variants.1.isAvailable', true)
            ->has('product.options.0.values', 2)
            ->has('product.options.1.values', 1)
            ->where('product.options.1.values.0.name', 'Black'));

        $this->get('/shades')->assertInertia(fn ($page) => $page->has('options', 1)->has('options.0.values', 1));
    }

    public function test_filters_must_all_match_the_same_variant(): void
    {
        $product = $this->productOnSale();
        $this->stock($product, '22 / Black');

        $this->assertFound(1, 'options[]=Length:28&options[]=Shade:Black');
        $this->assertFound(1, 'options[]=Length:28&options[]=Length:14');
        $this->assertFound(0, 'options[]=Shade:Brown');
        $this->assertFound(1, 'min_price=25');
        $this->assertFound(0, 'min_price=25&options[]=Length:22');
        $this->assertFound(1, 'in_stock=1');
        $this->assertFound(0, 'in_stock=1&options[]=Length:28');
        $this->assertFound(1, 'search=black');
        $this->assertFound(0, 'search=%25');
    }

    public function test_everything_can_be_bought_when_stock_is_not_tracked(): void
    {
        $this->productOnSale();
        Setting::query()->create(['key' => 'disabled_modules', 'value' => ['inventory']]);

        $this->assertFound(1, 'in_stock=1');
    }

    public function test_nonsense_in_the_address_is_ignored(): void
    {
        $this->productOnSale();

        $this->assertFound(1, 'search[]=a&options=x&min_price=abc&max_price[]=1&sort=drop&in_stock[]=1');
        $this->get('/products?options[][a]=b&page=-5')->assertOk();
        $this->getJson('/search/suggestions?term[]=a')->assertExactJson([]);
    }

    public function test_products_are_sorted_by_price(): void
    {
        $dear = $this->productOnSale();
        $cheap = $this->productOnSale();
        $cheap->variants()->where('title', '28 / Black')->update(['price' => 5]);

        foreach (['price-lowest' => $cheap, 'price-highest' => $dear] as $sort => $first) {
            $this->get("/products?sort={$sort}")->assertInertia(fn ($page) => $page->where('products.data.0.id', $first->id));
        }
    }

    public function test_hidden_collections_and_pages_are_not_found(): void
    {
        $collection = Collection::query()->create(['name' => 'Bone Silk']);
        $collection->products()->attach($this->productOnSale());
        $this->productOnSale();
        $page = Page::query()->create(['title' => 'Returns', 'body' => "## Hello\n<script>alert(1)</script>[x](javascript:alert(1))"]);

        $this->get('/collections/bone-silk')->assertInertia(fn ($inertia) => $inertia->where('total', 1)->has('products.data', 1));
        $this->get('/pages/returns')->assertInertia(fn ($inertia) => $inertia
            ->where('html', fn (string $html) => str_contains($html, '<h2>Hello</h2>') && ! str_contains($html, '<script') && ! str_contains($html, 'javascript:')));

        $collection->update(['is_visible' => false]);
        $page->update(['is_visible' => false]);
        $this->get('/collections/bone-silk')->assertNotFound();
        $this->get('/pages/returns')->assertNotFound();
        $this->get('/collections')->assertInertia(fn ($inertia) => $inertia->has('collections', 0));
    }

    public function test_home_sections_without_records_stay_hidden(): void
    {
        foreach ([SectionType::Hero, SectionType::Products, SectionType::Shades] as $position => $type) {
            HomeSection::query()->create(['type' => $type, 'heading' => $type->value, 'position' => $position]);
        }

        $this->get('/')->assertInertia(fn ($page) => $page->has('sections', 1)->where('sections.0.type', 'hero'));

        $this->productOnSale();
        $this->get('/')->assertInertia(fn ($page) => $page->has('sections', 3)->has('sections.1.items', 1));
    }

    public function test_the_client_content_is_loaded_once_and_later_edits_are_kept(): void
    {
        $this->seed(ClientStorefrontSeeder::class);
        HomeSection::query()->where('type', 'hero')->update(['heading' => 'Edited']);
        $this->seed(ClientStorefrontSeeder::class);

        // Products are drafts without prices, so only the opening and the collections show.
        $this->get('/')->assertInertia(fn ($page) => $page->has('sections', 2)
            ->where('sections.0.heading', 'Edited')->has('sections.1.items', 3)->has('shop.menus.header', 3));
    }

    public function test_shoppers_see_sort_and_filter_prices_in_their_currency(): void
    {
        app(StoreSettings::class)->update(['exchange_rates' => ['GBP' => '0.5']]);
        $converted = $this->productOnSale();
        $fixed = $this->productOnSale();
        $fixed->variants()->whereNotNull('price')->update(['prices' => ['GBP' => '4.99']]);
        $this->withCookie('currency', 'GBP');

        $this->get('/products?sort=price-lowest')->assertInertia(fn ($page) => $page
            ->where('shop.currency', 'GBP')->where('shop.currencies', ['USD', 'GBP'])
            ->where('products.data.0.id', $fixed->id)->where('products.data.0.price', '4.99')->where('products.data.0.hasPriceRange', false)
            ->where('products.data.1.id', $converted->id)->where('products.data.1.price', '10.00')->where('products.data.1.hasPriceRange', true));
        $this->assertFound(1, 'max_price=4.99');
        $this->assertFound(1, 'min_price=15');
        $this->assertFound(0, 'min_price=16');
        $this->get("/products/{$converted->slug}")->assertInertia(fn ($page) => $page->where('product.variants.1.price', '15.00'));

        // In the store's own currency nothing is converted.
        $this->withCookie('currency', 'USD');
        $this->assertFound(2, 'min_price=30');
    }

    public function test_only_currencies_with_a_rate_can_be_chosen(): void
    {
        $this->get('/')->assertInertia(fn ($page) => $page->where('shop.currencies', ['USD']));
        $this->post('/currency', ['currency' => 'CAD'])->assertSessionHasErrors('currency')->assertCookieMissing('currency');
        $this->withCookie('currency', 'CAD')->get('/')->assertInertia(fn ($page) => $page->where('shop.currency', 'USD'));
    }
}
