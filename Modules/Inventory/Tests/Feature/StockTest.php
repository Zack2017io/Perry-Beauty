<?php

namespace Modules\Inventory\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Enums\CatalogPermission;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Models\Setting;
use Modules\Core\Tests\CreatesUsers;
use Modules\Inventory\Enums\InventoryPermission;
use Modules\Inventory\Models\StockLevel;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Models\StockMovement;
use Tests\TestCase;

class StockTest extends TestCase
{
    use CreatesProducts, CreatesUsers, RefreshDatabase;

    private ProductVariant $variant;

    private StockLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->variant = $this->product()->variants()->sole();
        $this->location = StockLocation::query()->create(['name' => 'Shop']);
        $this->actingAs($this->userWith(...InventoryPermission::cases(), ...CatalogPermission::cases()));
    }

    private function adjust(string $reason, int $quantity)
    {
        return $this->put("/admin/stock/{$this->variant->id}", ['stock_location_id' => $this->location->id, 'reason' => $reason, 'quantity' => $quantity]);
    }

    private function onHand(): int
    {
        return (int) StockLevel::query()->where('product_variant_id', $this->variant->id)->sum('on_hand');
    }

    public function test_every_change_is_applied_and_recorded(): void
    {
        foreach ([['received', 10, 10], ['damaged', 3, 7], ['returned', 1, 8], ['lost', 2, 6], ['counted', 4, 4], ['counted', 0, 0]] as [$reason, $quantity, $expected]) {
            $this->adjust($reason, $quantity)->assertSessionHasNoErrors();
            $this->assertSame($expected, $this->onHand(), $reason);
        }

        $this->assertSame([10, -3, 1, -2, -2, -4], StockMovement::query()->orderBy('id')->pluck('change')->all());
        $this->assertSame([10, 7, 8, 6, 4, 0], StockMovement::query()->orderBy('id')->pluck('on_hand_after')->all());
    }

    public function test_stock_never_goes_below_zero(): void
    {
        $this->adjust('received', 2);

        $this->adjust('damaged', 3)->assertSessionHasErrors('quantity');
        $this->adjust('received', 0)->assertSessionHasErrors('quantity');

        $this->assertSame(2, $this->onHand());
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_the_database_rejects_changes_to_the_history(): void
    {
        $this->adjust('received', 2);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('append-only');
        StockMovement::query()->update(['change' => 99]);
    }

    public function test_only_variants_on_sale_count_as_low(): void
    {
        $lowRows = fn (int $count) => $this->get('/admin/stock?low=1')->assertInertia(fn ($page) => $page->has('variants.data', $count));
        $lowRows(0);

        $this->variant->update(['price' => 10]);
        $this->variant->product->update(['status' => ProductStatus::Active]);
        $lowRows(1);
        $this->get('/admin')->assertInertia(fn ($page) => $page->where('alerts.0.message', '1 variant on sale is low on stock'));

        $this->adjust('received', 6);
        $lowRows(0);
        $this->get('/admin')->assertInertia(fn ($page) => $page->has('alerts', 0));
        $this->get('/admin/stock')->assertInertia(fn ($page) => $page
            ->where('variants.data.0.total', 6)->where("variants.data.0.onHand.{$this->location->id}", 6));
    }

    public function test_a_variant_with_stock_cannot_be_removed_by_changing_options(): void
    {
        $product = $this->product(['Length' => ['22', '28']]);
        $this->variant = $product->variants()->where('title', '28')->sole();
        $this->adjust('received', 5);
        $option = $product->options()->with('values')->sole();
        $input = ['options' => [[...$option->only(['id', 'name', 'has_swatches']), 'values' => [$option->values[0]->only(['id', 'name', 'code', 'swatch'])]]]];

        $this->put("/admin/products/{$product->id}/options", $input)->assertSessionHasErrors('options');
        $this->assertSame(2, $product->variants()->count());
        $this->assertSame(2, $option->values()->count());

        $this->adjust('counted', 0);
        $this->put("/admin/products/{$product->id}/options", $input)->assertSessionHasNoErrors();
        $this->assertSame(1, $product->variants()->count());
    }

    public function test_locations_with_history_cannot_be_deleted(): void
    {
        $this->post('/admin/stock/locations', ['name' => 'Storeroom'])->assertSessionHasNoErrors();
        $this->post('/admin/stock/locations', ['name' => 'Storeroom'])->assertSessionHasErrors('name');
        $this->adjust('received', 1);

        $this->delete("/admin/stock/locations/{$this->location->id}")->assertInertiaFlash('notification.type', 'error');
        $this->assertModelExists($this->location);

        $storeroom = StockLocation::query()->where('name', 'Storeroom')->sole();
        $this->delete("/admin/stock/locations/{$storeroom->id}")->assertInertiaFlash('notification.type', 'success');
        $this->assertModelMissing($storeroom);
    }

    public function test_viewing_does_not_allow_changing(): void
    {
        $this->actingAs($this->userWith(InventoryPermission::ViewStock));

        $this->get("/admin/stock/{$this->variant->id}")->assertOk();
        $this->get('/admin/stock/locations')->assertForbidden();
        $this->adjust('received', 1)->assertForbidden();
    }

    public function test_switching_the_module_off_blocks_it_for_everyone(): void
    {
        Setting::query()->create(['key' => 'disabled_modules', 'value' => ['inventory']]);

        $this->actingAs($this->fullAccessUser())->get('/admin/stock')->assertForbidden();
        $this->get('/admin')->assertOk()->assertInertia(fn ($page) => $page
            ->where('auth.permissions', fn ($permissions) => $permissions->contains('catalog::products::view') && ! $permissions->contains('inventory::stock::view')));
    }
}
