<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Database\Seeders\ClientCatalogSeeder;
use Modules\Catalog\Enums\CatalogPermission;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Tests\CreatesUsers;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use CreatesProducts, CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs($this->userWith(CatalogPermission::ViewProducts, CatalogPermission::ManageProducts));
    }

    /** @return array<string, mixed> */
    private function details(array $changes = []): array
    {
        return ['name' => 'Bone Silk', 'description' => '', 'status' => 'draft', 'sku_prefix' => 'pb-bs', 'specifications' => [], 'collection_ids' => [], ...$changes];
    }

    /**
     * The product's options as the edit form sends them back.
     *
     * @return list<array<string, mixed>>
     */
    private function optionInput(Product $product): array
    {
        return $product->options()->with('values')->get()->map(fn ($option) => [
            ...$option->only(['id', 'name', 'has_swatches']),
            'values' => $option->values->map->only(['id', 'name', 'code', 'swatch'])->all(),
        ])->all();
    }

    /** @return array<string, mixed> */
    private function newValue(string $name, ?string $code = null): array
    {
        return ['id' => null, 'name' => $name, 'code' => $code, 'swatch' => null];
    }

    private function prices(Product $product): array
    {
        return $product->variants()->pluck('price', 'title')->all();
    }

    public function test_pages_need_their_permissions(): void
    {
        $product = $this->product();

        $this->get('/admin/products')->assertOk();
        $this->get('/admin/collections')->assertForbidden();

        $this->actingAs($this->userWith(CatalogPermission::ViewProducts))->get('/admin/products')->assertOk();
        $this->get("/admin/products/{$product->id}/edit")->assertForbidden();
        $this->put("/admin/products/{$product->id}/variants", [])->assertForbidden();
    }

    public function test_a_new_product_has_one_variant(): void
    {
        $collection = Collection::query()->create(['name' => 'Bone Silk']);

        $this->post('/admin/products', $this->details([
            'specifications' => [['name' => 'Weight', 'value' => '150g']], 'collection_ids' => [$collection->id],
        ]))->assertSessionHasNoErrors();

        $product = Product::query()->sole();
        $this->assertSame(['bone-silk', 'PB-BS'], [$product->slug, $product->sku_prefix]);
        $this->assertTrue($product->collections->contains($collection));
        $this->assertSame(['Default' => null], $this->prices($product));
        $this->assertDatabaseHas('audit_events', ['event' => 'product.created', 'subject_id' => $product->id]);
    }

    public function test_products_with_the_same_name_get_different_addresses(): void
    {
        $this->assertSame(['bone-silk', 'bone-silk-2'], [$this->product()->slug, $this->product()->slug]);
    }

    public function test_options_make_every_combination_with_readable_skus(): void
    {
        $product = $this->product();

        $this->put("/admin/products/{$product->id}/options", ['options' => [
            ['id' => null, 'name' => 'Length', 'has_swatches' => false, 'values' => [$this->newValue('22 inches', '22'), $this->newValue('28 inches', '28')]],
            ['id' => null, 'name' => 'Shade', 'has_swatches' => true, 'values' => [$this->newValue('Natural black', '1B')]],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(
            ['22 inches / Natural black' => 'PB-BS-22-1B', '28 inches / Natural black' => 'PB-BS-28-1B'],
            $product->variants()->pluck('sku', 'title')->all(),
        );
    }

    public function test_changing_options_keeps_the_prices_of_variants_that_remain(): void
    {
        $product = $this->product(['Length' => ['22', '28']]);
        $product->variants()->where('title', '22')->update(['price' => 20]);
        $product->variants()->where('title', '28')->update(['price' => 28]);

        // Rename one value, remove another, add a third and add a whole option.
        $options = $this->optionInput($product);
        $options[0]['values'] = [$this->newValue('14'), [...$options[0]['values'][1], 'name' => '28 inches']];
        $options[] = ['id' => null, 'name' => 'Shade', 'has_swatches' => true, 'values' => [$this->newValue('Black'), $this->newValue('Brown')]];

        $this->put("/admin/products/{$product->id}/options", ['options' => $options])->assertSessionHasNoErrors();

        $this->assertSame(
            ['14 / Black' => null, '14 / Brown' => null, '28 inches / Black' => '28.00', '28 inches / Brown' => null],
            $this->prices($product),
        );

        // Removing an option merges its variants back, and saving unchanged options changes nothing.
        $options = array_slice($this->optionInput($product), 0, 1);
        $this->put("/admin/products/{$product->id}/options", ['options' => $options])->assertSessionHasNoErrors();
        $ids = $product->variants()->pluck('id')->all();
        $this->put("/admin/products/{$product->id}/options", ['options' => $this->optionInput($product)]);

        $this->assertSame(['14' => null, '28 inches' => '28.00'], $this->prices($product));
        $this->assertSame($ids, $product->variants()->pluck('id')->all());
    }

    public function test_options_are_checked(): void
    {
        $product = $this->product();
        $values = fn (int $count): array => array_map(fn (int $number): array => $this->newValue("v{$number}"), range(1, $count));
        $option = fn (string $name, array $values): array => ['id' => null, 'name' => $name, 'has_swatches' => false, 'values' => $values];
        $url = "/admin/products/{$product->id}/options";

        $this->put($url, ['options' => [$option('A', $values(30)), $option('B', $values(30))]])->assertSessionHasErrors('options');
        $this->put($url, ['options' => [$option('A', [$this->newValue('Black'), $this->newValue('black ')])]])->assertSessionHasErrors('options.0.values');
        $this->put($url, ['options' => [$option('A', [])]])->assertSessionHasErrors('options.0.values');
        $this->put($url, ['options' => ['nonsense']])->assertSessionHasErrors();

        $other = $this->optionInput($this->product(['Length' => ['22']]));
        $this->put($url, ['options' => $other])->assertNotFound();
    }

    public function test_variants_can_swap_skus_and_other_products_skus_are_refused(): void
    {
        $product = $this->product(['Length' => ['22', '28']]);
        [$first, $second] = $product->variants()->get()->all();
        $url = "/admin/products/{$product->id}/variants";

        $this->put($url, ['variants' => [
            ['id' => $first->id, 'sku' => $second->sku, 'price' => '19.99'],
            ['id' => $second->id, 'sku' => $first->sku, 'price' => null],
        ]])->assertSessionHasNoErrors();
        $this->assertSame([$second->sku, '19.99'], [$first->fresh()->sku, $first->fresh()->price]);
        $this->assertSame($first->sku, $second->fresh()->sku);

        $other = $this->product();
        $this->put($url, ['variants' => [['id' => $first->id, 'sku' => $other->variants()->value('sku'), 'price' => '1.999']]])
            ->assertSessionHasErrors(['variants.0.sku', 'variants.0.price']);
        $this->put($url, ['variants' => [['id' => $other->variants()->value('id'), 'sku' => 'X', 'price' => '1']]])
            ->assertSessionHasErrors('variants.0.id');
    }

    public function test_an_active_product_always_has_a_price(): void
    {
        $product = $this->product();
        $variant = $product->variants()->sole();
        $url = "/admin/products/{$product->id}";

        $this->put($url, $this->details(['status' => 'active']))->assertSessionHasErrors('status');

        $this->put("{$url}/variants", ['variants' => [['id' => $variant->id, 'sku' => $variant->sku, 'price' => '9.50']]]);
        $this->put($url, $this->details(['status' => 'active']))->assertSessionHasNoErrors();
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);

        $this->put("{$url}/variants", ['variants' => [['id' => $variant->id, 'sku' => $variant->sku, 'price' => null]]])
            ->assertSessionHasErrors('variants');
    }

    public function test_photos_are_stored_per_product_and_can_be_linked_ordered_and_deleted(): void
    {
        $product = $this->product(['Shade' => ['Black', 'Brown']]);
        $url = "/admin/products/{$product->id}/photos";

        $this->post($url, ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])->assertSessionHasNoErrors();
        [$first, $second] = $product->photos()->get()->all();
        $this->assertStringStartsWith("products/{$product->id}/", $first->path);

        $brown = $product->options()->sole()->values()->where('name', 'Brown')->value('id');
        $this->put($url, ['photos' => [
            ['id' => $second->id, 'alt' => 'Brown hair', 'product_option_value_id' => $brown],
            ['id' => $first->id, 'alt' => 'Front', 'product_option_value_id' => null],
        ]])->assertSessionHasNoErrors();
        $this->assertSame([$second->id, $first->id], $product->photos()->pluck('id')->all());
        $this->assertSame($brown, $second->fresh()->product_option_value_id);

        $this->delete('/admin/products/'.$this->product()->id."/photos/{$first->id}")->assertNotFound();
        $this->delete("{$url}/{$first->id}")->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first->path)->assertExists($second->path);

        $this->post($url, ['photos' => [UploadedFile::fake()->create('virus.php', 1)]])->assertSessionHasErrors('photos.0');
    }

    public function test_products_can_be_found_by_name_or_sku(): void
    {
        $product = $this->product();
        $product->variants()->update(['sku' => 'FIND_ME']);

        foreach (['bone' => 1, 'find_me' => 1, '%' => 0, 'nothing' => 0] as $search => $count) {
            $this->get('/admin/products?search='.urlencode($search))->assertInertia(fn ($page) => $page->has('products.data', $count));
        }

        $this->get('/admin/products?status=active')->assertInertia(fn ($page) => $page->has('products.data', 0));
    }

    public function test_the_client_catalogue_can_be_loaded_twice(): void
    {
        $this->seed(ClientCatalogSeeder::class);
        $this->seed(ClientCatalogSeeder::class);

        $this->assertSame(3, Product::query()->where('status', ProductStatus::Draft)->count());
        $this->assertSame(8, ProductVariant::query()->count());
        $this->assertDatabaseHas('product_variants', ['sku' => 'PB-BS-28', 'price' => null]);
        $this->get('/admin/products/'.Product::query()->value('id').'/edit')->assertInertia(fn ($page) => $page
            ->has('product.options', 1)->has('product.variants', 3)->has('product.collection_ids', 1));
    }

    public function test_a_variant_can_have_its_own_price_in_another_currency(): void
    {
        $product = $this->product();
        $variant = $product->variants()->sole();
        $save = fn (array $prices) => $this->put("/admin/products/{$product->id}/variants", ['variants' => [
            ['id' => $variant->id, 'sku' => $variant->sku, 'price' => '20.00', 'prices' => $prices],
        ]]);

        $save(['GBP' => '15.00'])->assertSessionHasErrors();
        app(StoreSettings::class)->update(['exchange_rates' => ['CAD' => '1.37', 'GBP' => '0.79']]);

        $save(['GBP' => '15.00', 'CAD' => '29.00'])->assertSessionHasNoErrors();
        $this->assertSame(['CAD' => '29.00', 'GBP' => '15.00'], $variant->refresh()->prices);
        $logged = AuditEvent::query()->where('event', 'variant.updated')->count();
        $save(['GBP' => '15.00', 'CAD' => '29.00']);
        $this->assertSame($logged, AuditEvent::query()->where('event', 'variant.updated')->count());

        $save(['GBP' => '-1'])->assertSessionHasErrors('variants.0.prices.GBP');
        $save(['EUR' => '9.00'])->assertSessionHasErrors('variants.0.prices');
        $save(['GBP' => null])->assertSessionHasNoErrors();
        $this->assertSame(['CAD' => '29.00'], $variant->refresh()->prices);
    }
}
