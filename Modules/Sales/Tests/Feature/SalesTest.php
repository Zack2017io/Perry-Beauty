<?php

namespace Modules\Sales\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Models\Setting;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Tests\CreatesUsers;
use Modules\Customers\Models\Customer;
use Modules\Inventory\Enums\StockReason;
use Modules\Inventory\Models\StockLevel;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Services\StockService;
use Modules\Payments\Services\PaymentSettings;
use Modules\Payments\Tests\FakesStripe;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Enums\SalesPermission;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\CartItem;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingZone;
use Modules\Sales\Notifications\OrderUpdate;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use CreatesProducts, CreatesUsers, FakesStripe, RefreshDatabase;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->openCheckout();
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
            'expected_currency' => 'USD',
            ...$changes,
        ];
    }

    private function placeOrder(): Order
    {
        $this->zone();
        $this->add(6);
        $this->post('/checkout', $this->checkout('119.94'))->assertRedirect('https://checkout.stripe.com/cs_1');

        return Order::query()->sole();
    }

    private function payOrder(): Order
    {
        $order = $this->placeOrder();
        $this->payAtStripe();
        $this->get("/orders/{$order->token}")->assertOk();

        return $order->refresh();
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

    public function test_a_paid_order_takes_stock_from_all_locations_and_empties_the_bag(): void
    {
        $order = $this->payOrder();

        // 6 × 19.99 is over 100, so delivery is free.
        $this->assertSame(['119.94', '0.00', '119.94'], [$order->subtotal, $order->shipping_price, $order->total]);
        $this->assertSame('ada@example.com', $order->email);
        $this->assertSame(['USD', '1.0000000000'], [$order->base_currency, $order->exchange_rate]);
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
        app(PaymentSettings::class)->save(false, null);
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
        $order = $this->payOrder();
        $this->actingAs($this->userWith(SalesPermission::ViewOrders, SalesPermission::ManageOrders));

        $this->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Cancelled, 8], [$order->fresh()->status, $this->onHand()]);

        $this->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->put("/admin/orders/{$order->id}", ['status' => 'shipped'])->assertSessionHasErrors('status');
        $this->assertSame(8, $this->onHand());
    }

    public function test_an_order_is_shipped_with_tracking_and_then_delivered(): void
    {
        $order = $this->payOrder();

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

    public function test_items_are_reserved_but_nothing_is_ordered_until_it_is_paid(): void
    {
        $order = $this->placeOrder();

        $this->assertSame([OrderStatus::Unpaid, 2], [$order->status, $this->onHand()]);
        $this->assertSame(1, CartItem::query()->count());
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.status', 'unpaid'));
        Notification::assertNothingSent();

        $sent = $this->sessions['cs_1']['request'];
        $this->assertSame([1999, 6, 'usd'], [$sent['line_items'][0]['price_data']['unit_amount'], $sent['line_items'][0]['quantity'], $sent['line_items'][0]['price_data']['currency']]);
        $this->assertCount(1, $sent['line_items']);

        // Paid, looked at twice: one order, one email.
        $this->payAtStripe();
        $this->get("/orders/{$order->token}");
        $this->artisan('schedule:run');
        $this->assertSame([OrderStatus::Placed, 'pi_1'], [$order->fresh()->status, $order->fresh()->payment_id]);
        Notification::assertSentOnDemandTimes(OrderUpdate::class, 1);
    }

    public function test_delivery_is_charged_with_the_items(): void
    {
        $this->zone();
        $this->add(1);
        $this->post('/checkout', $this->checkout('27.49'))->assertSessionHasNoErrors();

        $lines = $this->sessions['cs_1']['request']['line_items'];
        $this->assertSame(2749, array_sum(array_map(fn (array $line): int => $line['price_data']['unit_amount'] * $line['quantity'], $lines)));
    }

    public function test_leaving_the_payment_page_frees_the_items_and_keeps_the_bag(): void
    {
        $this->placeOrder();

        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('left.address.city', 'Austin')->where('contents.isReady', true));
        $this->assertSame([0, 8, 'expired'], [Order::query()->count(), $this->onHand(), $this->sessions['cs_1']['status']]);

        // Ordering again opens a new payment page.
        $this->post('/checkout', $this->checkout('119.94'))->assertRedirect('https://checkout.stripe.com/cs_2');
    }

    public function test_going_back_after_paying_shows_the_order(): void
    {
        $order = $this->placeOrder();
        $this->payAtStripe();

        $this->get('/checkout')->assertRedirect("/orders/{$order->token}");
        $this->assertSame([OrderStatus::Placed, 2], [$order->fresh()->status, $this->onHand()]);
    }

    public function test_the_scheduler_finishes_what_the_browser_did_not(): void
    {
        $this->placeOrder();
        $this->payAtStripe('expired', 'unpaid', 'canceled');
        $this->artisan('schedule:run');
        $this->assertSame([0, 8], [Order::query()->count(), $this->onHand()]);

        // The server stopped before the payment page was opened.
        $this->post('/checkout', $this->checkout('119.94'));
        Order::query()->update(['payment_session_id' => null]);
        $this->artisan('schedule:run');
        $this->assertSame(1, Order::query()->count());
        $this->travel(6)->minutes();
        $this->artisan('schedule:run');
        $this->assertSame([0, 8], [Order::query()->count(), $this->onHand()]);
    }

    public function test_a_payment_still_in_progress_blocks_a_second_one(): void
    {
        $order = $this->placeOrder();
        $this->payAtStripe('complete', 'unpaid', 'processing');

        $this->post('/checkout', $this->checkout('39.98'))->assertSessionHasErrors('bag');
        $this->assertSame([OrderStatus::Unpaid, 2], [$order->fresh()->status, $this->onHand()]);

        $this->payAtStripe('complete', 'unpaid', 'requires_payment_method');
        $this->get("/orders/{$order->token}")->assertRedirect('/bag');
        $this->assertSame(8, $this->onHand());
    }

    public function test_nothing_is_kept_when_stripe_does_not_answer(): void
    {
        $this->zone();
        $this->add(1);
        $this->isStripeDown = true;
        $this->post('/checkout', $this->checkout('27.49'))->assertSessionHasErrors('bag');
        $this->assertSame([0, 8], [Order::query()->count(), $this->onHand()]);

        // An order that may have been paid is never removed on a guess.
        $this->isStripeDown = false;
        $this->post('/checkout', $this->checkout('27.49'))->assertSessionHasNoErrors();
        $this->isStripeDown = true;
        $this->get('/bag')->assertOk();
        $this->get('/orders/'.Order::query()->sole()->token)->assertOk();
        $this->artisan('schedule:run');
        $this->assertSame(1, Order::query()->count());
    }

    public function test_an_order_is_refunded_in_part_and_the_rest_when_cancelled(): void
    {
        $order = $this->payOrder();
        $url = "/admin/orders/{$order->id}";
        $this->actingAs($this->userWith(SalesPermission::ViewOrders, SalesPermission::ManageOrders))->post("{$url}/refund", ['amount' => '1'])->assertForbidden();

        $this->actingAs($this->userWith(...SalesPermission::cases()));
        $this->post("{$url}/refund", ['amount' => '119.95'])->assertSessionHasErrors('refund');
        $this->post("{$url}/refund", ['amount' => '-5'])->assertSessionHasErrors('amount');
        $this->post("{$url}/refund", ['amount' => '19.94'])->assertSessionHasNoErrors();
        $this->assertSame([1994, '19.94'], [$this->refundedCents, $order->fresh()->refunded_total]);

        $this->isStripeDown = true;
        $this->put($url, ['status' => 'cancelled'])->assertSessionHasErrors('refund');
        $this->assertSame([OrderStatus::Placed, 2], [$order->fresh()->status, $this->onHand()]);

        $this->isStripeDown = false;
        $this->put($url, ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame([11994, '119.94', 8], [$this->refundedCents, $order->fresh()->refunded_total, $this->onHand()]);
        $this->post("{$url}/refund", ['amount' => '1'])->assertSessionHasErrors('refund');
    }

    public function test_customers_see_only_their_own_orders(): void
    {
        $customer = fn (string $email): Customer => Customer::query()->create(['name' => 'Ada', 'email' => $email, 'password' => 'correct-horse-1']);
        $this->get('/account/orders')->assertRedirect('/account/login');

        $this->actingAs($customer('ada@example.com'), 'customer');
        $this->placeOrder();
        $this->get('/account/orders')->assertInertia(fn ($page) => $page->has('orders.data', 0));
        $this->payAtStripe();
        $this->artisan('schedule:run');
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

    private function shopIn(string $currency): void
    {
        app(StoreSettings::class)->update(['exchange_rates' => ['CAD' => '1.37', 'GBP' => '0.79']]);
        $this->post('/currency', ['currency' => $currency])->assertSessionHasNoErrors()->assertCookie('currency', $currency);
        $this->withCookie('currency', $currency);
    }

    public function test_an_order_is_charged_in_the_currency_the_shopper_chose(): void
    {
        $this->zone();
        $this->shopIn('CAD');
        $this->add(2);

        // 19.99 × 1.37 is 27.39, and delivery is 7.50 × 1.37.
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('contents.subtotal', '54.78')->where('shop.currency', 'CAD'));
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('destinations.0.rates.0.price', '10.28'));
        $this->post('/checkout', $this->checkout('65.06'))->assertSessionHasErrors('bag');
        $this->post('/checkout', $this->checkout('65.06', ['expected_currency' => 'CAD']))->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame(['CAD', '54.78', '10.28', '65.06'], [$order->currency, $order->subtotal, $order->shipping_price, $order->total]);
        $this->assertSame(['27.39', '19.99'], [$order->items->sole()->price, $order->items->sole()->base_price]);
        $this->assertSame(['USD', '1.3700000000'], [$order->base_currency, $order->exchange_rate]);
        $this->assertEquals(['order' => $order->id, 'base_currency' => 'USD', 'exchange_rate' => '1.3700000000'], $this->sessions['cs_1']['request']['payment_intent_data']['metadata']);
        $this->assertSame(['cad', 2739], [
            $this->sessions['cs_1']['request']['line_items'][0]['price_data']['currency'],
            $this->sessions['cs_1']['request']['line_items'][0]['price_data']['unit_amount'],
        ]);

        // A paid order keeps its currency and amounts, whatever the store changes later.
        $this->payAtStripe();
        app(StoreSettings::class)->update(['exchange_rates' => []]);
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.currency', 'CAD')->where('order.total', '65.06')->where('shop.currency', 'USD'));
        $this->assertSame('1.3700000000', $order->refresh()->exchange_rate);
    }

    public function test_free_delivery_and_fixed_prices_follow_the_currency(): void
    {
        $this->zone();
        $this->variant->update(['prices' => ['GBP' => '40.00', 'CAD' => '10.00']]);
        $this->shopIn('GBP');
        $this->add(1);
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('contents.subtotal', '40.00')->where('destinations.0.rates.0.price', '5.93'));

        // Free from 100 dollars, which is 79 pounds.
        $this->add(1);
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('contents.subtotal', '80.00')->where('destinations.0.rates.0.price', '0.00'));
    }

    public function test_browsing_does_not_use_up_the_attempts_to_check_out(): void
    {
        $this->zone();
        $this->add(1);

        for ($i = 0; $i < 12; $i++) {
            $this->getJson('/search/suggestions?term=bone')->assertOk();
        }

        $this->post('/checkout', $this->checkout('27.49'))->assertRedirect('https://checkout.stripe.com/cs_1');
    }

    public function test_sales_tax_is_added_by_stripe_and_kept_on_the_order(): void
    {
        app(PaymentSettings::class)->save(true, null, collectsTax: true);
        $this->zone();
        $this->add(1);
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('collectsTax', true));

        // Without a postal code Stripe cannot tell the tax, and the items are free again.
        $this->post('/checkout', $this->checkout('27.49'))->assertSessionHasErrors('address.postal_code');
        $this->assertSame([0, 8], [Order::query()->count(), $this->onHand()]);

        $address = ['name' => 'Ada', 'line1' => '1 M St NW', 'city' => 'Washington', 'region' => 'DC', 'postal_code' => '20001', 'country' => 'US'];
        $this->post('/checkout', $this->checkout('27.49', ['address' => $address]))->assertSessionHasNoErrors();
        $this->assertSame('20001', $this->customer['shipping']['address']['postal_code']);
        $request = end($this->sessions)['request'];
        $this->assertSame(['cus_1', 'true', false], [$request['customer'], $request['automatic_tax']['enabled'], isset($request['customer_email'])]);
        $this->assertSame('txcd_92010001', $request['line_items'][1]['price_data']['product_data']['tax_code']);

        $this->taxCents = 165;
        $this->payAtStripe();
        $order = Order::query()->sole();
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.tax_total', '1.65')->where('order.total', '29.14'));
        // Asking Stripe again adds nothing.
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.total', '29.14'));

        // Cancelling sends the tax back too.
        $this->actingAs($this->userWith(SalesPermission::ManageOrders));
        $this->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame([2914, '29.14'], [$this->refundedCents, $order->refresh()->refunded_total]);
    }

    public function test_delivery_can_have_its_own_price_per_currency(): void
    {
        app(StoreSettings::class)->update(['exchange_rates' => ['GBP' => '0.5']]);
        $rate = ['name' => 'Post', 'price' => '8', 'free_from' => '100', 'delivery_estimate' => null];
        $save = fn (array $changes) => $this->actingAs($this->userWith(SalesPermission::ManageShipping))
            ->post('/admin/shipping', ['name' => 'US', 'countries' => 'us', 'rates' => [[...$rate, ...$changes]]]);
        $save(['prices' => ['EUR' => '1']])->assertSessionHasErrors('rates.0.prices');
        $save(['prices' => ['GBP' => '3.50'], 'free_from_prices' => ['GBP' => '15']])->assertSessionHasNoErrors();

        $this->withCookie('currency', 'GBP');
        $this->add(1);
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('destinations.0.rates.0.price', '3.50'));
        $this->add(1);
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('destinations.0.rates.0.price', '0.00'));

        ShippingZone::query()->sole()->rates()->update(['prices' => '{}', 'free_from_prices' => '{}']);
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('destinations.0.rates.0.price', '4.00'));
    }

    public function test_the_store_writes_its_own_order_messages(): void
    {
        $this->actingAs($this->userWith())->put('/admin/messages', [])->assertForbidden();
        $this->actingAs($this->userWith(CorePermission::ManageMessages));
        $this->get('/admin/messages')->assertOk();
        $this->put('/admin/messages', ['order_subject' => 'Hi from {store} about {order}', 'order_placed_email' => 'Thanks, lovely!', 'order_placed_page' => ''])->assertSessionHasNoErrors();

        $order = $this->payOrder();
        $store = config('store.name');
        Notification::assertSentOnDemand(OrderUpdate::class, function (OrderUpdate $update, array $channels, AnonymousNotifiable $to) use ($order, $store): bool {
            $mail = $update->toMail($to);

            return $mail->subject === "Hi from {$store} about {$order->id}" && $mail->introLines[0] === 'Thanks, lovely!';
        });
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('message', config('messages.order_placed_page.text')));
    }
}
