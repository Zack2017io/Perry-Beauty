<?php

namespace Modules\Sales\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Models\Setting;
use Modules\Core\Tests\CreatesUsers;
use Modules\Customers\Models\Customer;
use Modules\Inventory\Enums\StockReason;
use Modules\Inventory\Models\StockLevel;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Services\StockService;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Enums\SalesPermission;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingZone;
use Modules\Sales\Notifications\OrderUpdate;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use CreatesProducts, CreatesUsers, RefreshDatabase;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['sales.checkout_open' => true]);
        $this->variant = $this->variantOnSale('19.99');
        $this->stock('Shop', 3);
        $this->stock('Storeroom', 5);
    }

    private function variantOnSale(string $price): ProductVariant
    {
        $product = $this->product();
        $product->update(['status' => ProductStatus::Active]);
        $variant = $product->variants()->sole();
        $variant->update(['price' => $price]);

        return $variant;
    }

    private function stock(string $location, int $quantity): void
    {
        app(StockService::class)->adjust($this->variant, StockLocation::query()->firstOrCreate(['name' => $location]), StockReason::Received, $quantity);
    }

    private function onHand(): int
    {
        return (int) StockLevel::query()->where('product_variant_id', $this->variant->id)->sum('on_hand');
    }

    private function zone(): ShippingZone
    {
        $zone = ShippingZone::query()->create(['name' => 'North America', 'countries' => ['US', 'CA']]);
        $zone->rates()->create(['name' => 'Standard', 'price' => '7.50', 'free_from' => '100']);

        return $zone;
    }

    private function add(int $quantity)
    {
        $response = $this->post("/bag/{$this->variant->id}", ['quantity' => $quantity]);

        if ($cart = Cart::query()->first()) {
            $this->withCookie('bag', $cart->token);
        }

        return $response;
    }

    /** @return array<string, mixed> */
    private function checkout(string $total, array $changes = []): array
    {
        return [
            'email' => 'Ada@example.com',
            'address' => ['name' => 'Ada', 'line1' => '1 Main St', 'city' => 'Austin', 'country' => 'US'],
            'shipping_rate_id' => ShippingZone::query()->first()?->rates()->value('id'),
            'expected_total' => $total,
            ...$changes,
        ];
    }

    private function placeOrder(): Order
    {
        $this->zone();
        $this->add(6);
        $this->post('/checkout', $this->checkout('119.94'))->assertSessionHasNoErrors();

        return Order::query()->sole();
    }

    public function test_the_bag_adds_changes_and_removes_within_stock(): void
    {
        $this->add(2)->assertSessionHasNoErrors();
        $this->add(3);
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('bag.count', 5)
            ->where('contents.subtotal', '99.95')->where('contents.isReady', true));

        $this->add(4)->assertSessionHasErrors(['quantity' => 'Only 8 left.']);
        $this->put("/bag/{$this->variant->id}", ['quantity' => 9])->assertSessionHasErrors('quantity');
        $this->put("/bag/{$this->variant->id}", ['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->put("/bag/{$this->variant->id}", ['quantity' => 1])->assertSessionHasNoErrors();
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('bag.count', 1));

        $this->delete("/bag/{$this->variant->id}");
        $this->get('/bag')->assertInertia(fn ($page) => $page->has('contents.lines', 0)->where('contents.isReady', false));
    }

    public function test_shoppers_do_not_see_each_others_bags(): void
    {
        $this->add(2);

        $this->withCookie('bag', 'something-else')->get('/bag')->assertInertia(fn ($page) => $page->where('bag.count', 0));
    }

    public function test_products_that_are_not_for_sale_cannot_be_bought(): void
    {
        $this->zone();
        $this->add(1);
        $this->variant->product->update(['status' => ProductStatus::Archived]);

        $this->get('/bag')->assertInertia(fn ($page) => $page->where('contents.lines.0.problem', 'No longer for sale.')
            ->where('contents.subtotal', '0.00')->where('contents.isReady', false));
        $this->get('/checkout')->assertRedirect('/bag');
        $this->post('/checkout', $this->checkout('27.49'))->assertSessionHasErrors('bag');
        $this->add(1)->assertSessionHasErrors('quantity');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_an_order_takes_stock_from_all_locations_and_empties_the_bag(): void
    {
        $order = $this->placeOrder();

        // 6 × 19.99 is over 100, so delivery is free.
        $this->assertSame(['119.94', '0.00', '119.94'], [$order->subtotal, $order->shipping_price, $order->total]);
        $this->assertSame('ada@example.com', $order->email);
        $this->assertSame(2, $this->onHand());
        $this->assertSame([5, 1], array_column($order->items->sole()->stock_taken, 'quantity'));
        $this->assertSame(2, StockMovement::query()->where('reason', 'sold')->count());
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('bag.count', 0));
        $this->get("/orders/{$order->token}")->assertOk()->assertInertia(fn ($page) => $page->where('order.total', '119.94'));
        $this->get("/orders/{$order->id}")->assertNotFound();
        Notification::assertSentOnDemand(OrderUpdate::class, fn ($mail, $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'ada@example.com'
            && str_contains(implode($mail->toMail($to)->introLines), '6 × Bone Silk'));

        // Sending the form a second time cannot order again.
        $this->post('/checkout', $this->checkout('119.94'))->assertSessionHasErrors('bag');
        $this->assertSame(1, Order::query()->count());
    }

    public function test_the_total_shown_must_be_the_total_charged(): void
    {
        $this->zone();
        $this->add(1);

        $this->post('/checkout', $this->checkout('0.01'))->assertSessionHasErrors('bag');
        $this->variant->update(['price' => '25.00']);
        $this->post('/checkout', $this->checkout('27.49'))->assertSessionHasErrors('bag');
        $this->assertSame([0, 8], [Order::query()->count(), $this->onHand()]);

        $this->post('/checkout', $this->checkout('32.50'))->assertSessionHasNoErrors();
        $this->assertSame('25.00', Order::query()->sole()->items->sole()->price);
    }

    public function test_the_delivery_method_must_belong_to_the_country(): void
    {
        $this->zone();
        $this->add(1);
        $address = ['name' => 'Ada', 'line1' => '1 High St', 'city' => 'London', 'country' => 'GB'];

        $this->post('/checkout', $this->checkout('27.49', ['address' => $address]))->assertSessionHasErrors('shipping_rate_id');
        $this->get('/checkout')->assertInertia(fn ($page) => $page->has('destinations', 2)->where('destinations.0.name', 'Canada'));
    }

    public function test_an_order_fails_as_a_whole_when_stock_runs_out(): void
    {
        $this->zone();
        $this->add(6);
        app(StockService::class)->adjust($this->variant, StockLocation::query()->where('name', 'Storeroom')->sole(), StockReason::Counted, 0);

        $this->post('/checkout', $this->checkout('119.94'))->assertSessionHasErrors('bag');
        $this->assertSame([0, 3], [Order::query()->count(), $this->onHand()]);
    }

    public function test_nothing_can_be_ordered_while_checkout_is_closed(): void
    {
        config(['sales.checkout_open' => false]);
        $this->zone();
        $this->add(1);

        $this->get('/checkout')->assertRedirect('/bag');
        $this->post('/checkout', $this->checkout('27.49'))->assertRedirect('/bag');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_orders_work_without_stock_tracking(): void
    {
        Setting::query()->create(['key' => 'disabled_modules', 'value' => ['inventory']]);
        $this->zone();
        $this->add(50)->assertSessionHasNoErrors();

        $this->post('/checkout', $this->checkout('999.50'))->assertSessionHasNoErrors();
        $this->assertSame([[], 8], [Order::query()->sole()->items->sole()->stock_taken, $this->onHand()]);
    }

    public function test_cancelling_puts_the_stock_back_once(): void
    {
        $order = $this->placeOrder();
        $this->actingAs($this->userWith(SalesPermission::ViewOrders, SalesPermission::ManageOrders));

        $this->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Cancelled, 8], [$order->fresh()->status, $this->onHand()]);

        $this->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->put("/admin/orders/{$order->id}", ['status' => 'shipped'])->assertSessionHasErrors('status');
        $this->assertSame(8, $this->onHand());
    }

    public function test_an_order_is_shipped_with_tracking_and_then_delivered(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->userWith(SalesPermission::ViewOrders));
        $this->get('/admin')->assertInertia(fn ($page) => $page->where('alerts.0.message', '1 order to ship'));
        $this->get("/admin/orders?search={$order->id}&status=placed")->assertInertia(fn ($page) => $page->has('orders.data', 1));
        $this->get("/admin/orders/{$order->id}")->assertInertia(fn ($page) => $page->where('order.address.countryName', 'United States'));
        $this->put("/admin/orders/{$order->id}", ['status' => 'shipped'])->assertForbidden();

        $this->actingAs($this->userWith(SalesPermission::ViewOrders, SalesPermission::ManageOrders));
        $this->put("/admin/orders/{$order->id}", ['status' => 'shipped', 'tracking_url' => 'javascript:alert(1)'])->assertSessionHasErrors('tracking_url');
        $this->put("/admin/orders/{$order->id}", ['status' => 'shipped', 'tracking_number' => 'T1'])->assertSessionHasNoErrors();
        $this->put("/admin/orders/{$order->id}", ['status' => 'delivered', 'tracking_number' => 'T2'])->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Delivered, 'T1'], [$order->fresh()->status, $order->fresh()->tracking_number]);
    }

    public function test_customers_see_only_their_own_orders(): void
    {
        $customer = fn (string $email): Customer => Customer::query()->create(['name' => 'Ada', 'email' => $email, 'password' => 'correct-horse-1']);
        $this->get('/account/orders')->assertRedirect('/account/login');

        $this->actingAs($customer('ada@example.com'), 'customer');
        $this->placeOrder();
        $this->get('/account/orders')->assertInertia(fn ($page) => $page->has('orders.data', 1));

        $this->flushSession()->actingAs($customer('eve@example.com'), 'customer');
        $this->get('/account/orders')->assertInertia(fn ($page) => $page->has('orders.data', 0));
    }

    public function test_a_country_is_in_one_shipping_zone_only(): void
    {
        $this->actingAs($this->userWith(SalesPermission::ManageShipping));
        $input = ['name' => 'UK', 'countries' => 'gb, ie', 'rates' => [['name' => 'Post', 'price' => '5', 'free_from' => null, 'delivery_estimate' => null]]];

        $this->post('/admin/shipping', $input)->assertSessionHasNoErrors();
        $zone = ShippingZone::query()->sole();
        $this->assertSame(['GB', 'IE'], $zone->countries);
        $this->get("/admin/shipping/{$zone->id}/edit")->assertInertia(fn ($page) => $page->where('zone.rates.0.price', '5.00'));

        $this->post('/admin/shipping', $input)->assertSessionHasErrors('countries.0');
        $this->post('/admin/shipping', [...$input, 'countries' => 'XX'])->assertSessionHasErrors('countries.0');
        $this->put("/admin/shipping/{$zone->id}", $input)->assertSessionHasNoErrors();
        $this->delete("/admin/shipping/{$zone->id}")->assertRedirect('/admin/shipping');
        $this->assertModelMissing($zone);
    }

    public function test_old_bags_are_removed(): void
    {
        $this->add(1);
        $this->travel(61)->days();
        $this->artisan('model:prune', ['--model' => [Cart::class]]);

        $this->assertSame(0, Cart::query()->count());
    }
}
