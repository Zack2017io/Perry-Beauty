<?php

namespace Modules\Sales\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Setting;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Tests\CreatesUsers;
use Modules\Payments\Tests\FakesStripe;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Enums\SalesPermission;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Discount;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingZone;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use CreatesProducts, CreatesUsers, FakesStripe, RefreshDatabase;

    private ProductVariant $cheap;

    private ProductVariant $dear;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->openCheckout();
        Setting::query()->updateOrCreate(['key' => 'disabled_modules'], ['value' => ['inventory']]);
        app(StoreSettings::class)->update([]);
        $zone = ShippingZone::query()->create(['name' => 'US', 'countries' => ['US']]);
        $zone->rates()->create(['name' => 'Standard', 'price' => '5']);

        $this->cheap = $this->variant('10.00');
        $this->dear = $this->variant('20.00');
        $this->add($this->cheap, 1);
        $this->withCookie('bag', Cart::query()->sole()->token);
        $this->add($this->dear, 2);
    }

    private function variant(string $price): ProductVariant
    {
        $product = $this->product();
        $product->update(['status' => ProductStatus::Active]);
        $product->variants()->update(['price' => $price]);

        return $product->variants()->sole();
    }

    private function add(ProductVariant $variant, int $quantity): void
    {
        $this->post("/bag/{$variant->id}", ['quantity' => $quantity])->assertSessionHasNoErrors();
    }

    /** @param  array<string, mixed>  $values */
    private function discount(array $values): Discount
    {
        return Discount::query()->create([
            'name' => 'Sale', 'code' => 'SAVE', 'kind' => 'percentage', 'value' => 10, 'product_ids' => [], 'collection_ids' => [], 'is_active' => true, ...$values,
        ]);
    }

    private function applyCode(string $code = 'save')
    {
        return $this->post('/bag/discount', ['code' => $code]);
    }

    private function assertDiscount(string $amount, ?string $label): void
    {
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('contents.discount.amount', $amount)->where('contents.discount.label', $label));
    }

    private function checkout(string $total, string $email = 'ada@example.com')
    {
        return $this->post('/checkout', [
            'email' => $email,
            'address' => ['name' => 'Ada', 'line1' => '1 Main St', 'city' => 'Austin', 'country' => 'US'],
            'shipping_rate_id' => ShippingZone::query()->first()->rates()->value('id'),
            'expected_total' => $total,
            'expected_currency' => 'USD',
        ]);
    }

    public function test_a_code_takes_its_part_off_and_stripe_charges_the_new_total(): void
    {
        $this->discount(['kind' => 'amount', 'value' => '10.01']);
        $this->applyCode('nothing')->assertSessionHasErrors(['code' => 'This code is not valid.']);
        $this->applyCode(' save ')->assertSessionHasNoErrors();
        $this->assertDiscount('10.01', 'Sale (SAVE)');

        // 50.00 - 10.01 + 5.00 delivery.
        $this->checkout('55.00')->assertSessionHasErrors('bag');
        $this->checkout('44.99')->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $this->assertSame(['50.00', '10.01', '44.99', 'Sale (SAVE)'], [$order->subtotal, $order->discount_total, $order->total, $order->discount_name]);
        $this->assertSame(['2.00', '8.01'], $order->items->pluck('discount')->all());

        $sent = array_map(fn (array $line): int => $line['price_data']['unit_amount'] * $line['quantity'], $this->sessions['cs_1']['request']['line_items']);
        $this->assertSame([800, 3199, 500], array_values($sent));

        $this->payAtStripe();
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.discount_total', '10.01')->where('order.total', '44.99'));
        $this->assertNull(Cart::query()->sole()->discount_code);
    }

    public function test_a_discount_can_be_kept_to_some_products(): void
    {
        $collection = Collection::query()->create(['name' => 'Luxe', 'is_visible' => true]);
        $this->dear->product->collections()->attach($collection);
        $discount = $this->discount(['collection_ids' => [$collection->id], 'value' => 50]);
        $this->applyCode();
        $this->assertDiscount('20.00', 'Sale (SAVE)');

        $discount->update(['collection_ids' => [], 'product_ids' => [$this->cheap->product_id]]);
        $this->assertDiscount('5.00', 'Sale (SAVE)');

        // Its minimums count only those products.
        $discount->update(['minimum_subtotal' => '10.01']);
        $this->assertDiscount('0.00', null);
        $discount->update(['minimum_subtotal' => '10', 'minimum_quantity' => 2]);
        $this->assertDiscount('0.00', null);

        // A deleted collection never turns into a discount on everything.
        $discount->update(['product_ids' => [], 'collection_ids' => [$collection->id], 'minimum_subtotal' => null, 'minimum_quantity' => null]);
        $collection->delete();
        $this->assertDiscount('0.00', null);
    }

    public function test_dates_and_limits_are_respected(): void
    {
        $discount = $this->discount(['starts_at' => now()->addHour()]);
        $this->applyCode()->assertSessionHasErrors('code');
        $discount->update(['starts_at' => now()->subHour(), 'ends_at' => now()->subMinute()]);
        $this->applyCode()->assertSessionHasErrors(['code' => 'This code has expired.']);
        $discount->update(['ends_at' => null, 'usage_limit' => 1, 'once_per_customer' => true]);
        $this->applyCode()->assertSessionHasNoErrors();

        // Someone who used it before finds out once their email is known.
        $used = Order::query()->create([
            'token' => 'used', 'status' => OrderStatus::Placed, 'email' => 'ada@example.com', 'address' => [], 'currency' => 'USD', 'subtotal' => 1,
            'shipping_name' => 'x', 'shipping_price' => 0, 'total' => 1, 'discount_id' => $discount->id,
        ]);
        $discount->update(['usage_limit' => 5]);
        $this->checkout('50.00')->assertSessionHasErrors(['bag' => 'You have already used this code.']);
        $this->checkout('50.00', 'other@example.com')->assertSessionHasNoErrors();
        $this->sessions = array_map(fn (array $session): array => [...$session, 'status' => 'expired'], $this->sessions);

        $discount->update(['usage_limit' => 1]);
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('contents.discount.problem', 'This code has been used up.'));
        $used->update(['status' => OrderStatus::Cancelled]);
        $this->assertDiscount('5.00', 'Sale (SAVE)');

        $this->delete('/bag/discount');
        $this->assertDiscount('0.00', null);
    }

    public function test_the_shopper_gets_the_better_of_a_code_and_an_automatic_discount(): void
    {
        $this->discount(['name' => 'Everyone', 'code' => null, 'value' => 20]);
        $this->discount(['name' => 'Less', 'code' => null, 'value' => 5]);
        $this->assertDiscount('10.00', 'Everyone');

        $code = $this->discount(['value' => 10]);
        $this->applyCode();
        $this->assertDiscount('10.00', 'Everyone');
        $code->update(['value' => 30]);
        $this->assertDiscount('15.00', 'Sale (SAVE)');
    }

    public function test_free_delivery_and_an_order_that_costs_nothing(): void
    {
        $discount = $this->discount(['kind' => 'free_delivery', 'value' => null]);
        $this->applyCode();
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('destinations.0.rates.0.price', '0.00'));
        $this->checkout('55.00')->assertSessionHasErrors('bag');
        $this->checkout('50.00')->assertSessionHasNoErrors();
        $this->get('/bag');
        $this->assertSame(0, Order::query()->count());

        $discount->update(['kind' => 'percentage', 'value' => 100]);
        ShippingZone::query()->first()->rates()->update(['price' => 0]);
        $this->checkout('0.00')->assertRedirectContains('/orders/');
        $order = Order::query()->sole();
        $this->assertSame([OrderStatus::Placed, '0.00', null], [$order->status, $order->total, $order->payment_id]);
        $this->assertSame(0, Cart::query()->sole()->items()->count());

        $this->actingAs($this->userWith(SalesPermission::ManageOrders))->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->refundedCents);
    }

    public function test_amounts_follow_the_shoppers_currency(): void
    {
        app(StoreSettings::class)->update(['exchange_rates' => ['GBP' => '0.5']]);
        $this->discount(['kind' => 'amount', 'value' => '10', 'minimum_subtotal' => '50']);
        $this->withCookie('currency', 'GBP');
        $this->applyCode()->assertSessionHasNoErrors();
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('contents.subtotal', '25.00')->where('contents.discount.amount', '5.00'));
    }

    public function test_discounts_are_managed_with_their_permission(): void
    {
        $input = [
            'name' => 'Spring', 'code' => 'spring-10', 'kind' => 'percentage', 'value' => '10', 'product_ids' => [$this->cheap->product_id], 'collection_ids' => [],
            'minimum_subtotal' => null, 'minimum_quantity' => null, 'usage_limit' => null, 'once_per_customer' => true, 'is_active' => true, 'starts_at' => null, 'ends_at' => null,
        ];
        $this->actingAs($this->userWith(SalesPermission::ManageOrders))->post('/admin/discounts', $input)->assertForbidden();
        $this->actingAs($this->userWith(SalesPermission::ManageDiscounts));

        $this->post('/admin/discounts', $input)->assertSessionHasNoErrors();
        $discount = Discount::query()->sole();
        $this->assertSame('SPRING-10', $discount->code);
        $this->get('/admin/discounts')->assertOk()->assertInertia(fn ($page) => $page->where('discounts.data.0.name', 'Spring'));
        $this->get("/admin/discounts/{$discount->id}/edit")->assertOk();

        $this->post('/admin/discounts', $input)->assertSessionHasErrors('code');
        $this->put("/admin/discounts/{$discount->id}", [...$input, 'value' => '101'])->assertSessionHasErrors('value');
        $this->put("/admin/discounts/{$discount->id}", [...$input, 'code' => ''])->assertSessionHasErrors('once_per_customer');
        $this->put("/admin/discounts/{$discount->id}", [...$input, 'starts_at' => '2027-01-02T00:00:00Z', 'ends_at' => '2027-01-01T00:00:00Z'])->assertSessionHasErrors('ends_at');
        $this->put("/admin/discounts/{$discount->id}", [...$input, 'kind' => 'free_delivery'])->assertSessionHasNoErrors();
        $this->assertNull($discount->refresh()->value);

        $this->delete("/admin/discounts/{$discount->id}")->assertRedirect('/admin/discounts');
        $this->assertSame(['discount.created', 'discount.updated', 'discount.deleted'], AuditEvent::query()->where('event', 'like', 'discount.%')->orderBy('id')->pluck('event')->all());
    }
}
