<?php

namespace Modules\Loyalty\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Tests\CreatesUsers;
use Modules\Customers\Models\Customer;
use Modules\Loyalty\Enums\LoyaltyPermission;
use Modules\Loyalty\Services\LoyaltyProgram;
use Modules\Loyalty\Services\Points;
use Modules\Payments\Tests\FakesStripe;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Enums\SalesPermission;
use Modules\Sales\Models\Discount;
use Modules\Sales\Models\Order;
use Modules\Sales\Services\OrderRefunds;
use Modules\Sales\Services\OrderService;
use Tests\TestCase;

class LoyaltyTest extends TestCase
{
    use CreatesProducts, CreatesUsers, FakesStripe, RefreshDatabase;

    private Customer $member;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->openCheckout();
        $this->member = Customer::query()->create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'correct-horse-1']);
        $this->program();
    }

    private function program(array $changes = []): void
    {
        app(LoyaltyProgram::class)->update(['is_on' => true, 'points_per_unit' => '2', 'rewards' => [['points' => 100, 'amount' => '5']], ...$changes]);
    }

    /** 40.00 of goods after a discount, a gift card of 50.00 and 10.00 delivery, in a currency worth half. */
    private function order(array $changes = []): Order
    {
        $order = Order::query()->create([
            'token' => fake()->uuid(), 'customer_id' => $this->member->id, 'status' => OrderStatus::Placed, 'email' => 'ada@example.com',
            'address' => ['name' => 'Ada', 'line1' => '1 M St', 'city' => 'Washington', 'country' => 'US'],
            'currency' => 'GBP', 'base_currency' => 'USD', 'exchange_rate' => '0.5', 'payment_id' => 'pi_1',
            'subtotal' => '95', 'discount_total' => '5', 'shipping_name' => 'Post', 'shipping_price' => '10', 'total' => '100', ...$changes,
        ]);
        $item = ['product_variant_id' => $this->product()->variants()->value('id'), 'variant_title' => 'Default', 'sku' => 'X', 'quantity' => 1, 'stock_taken' => []];
        $order->items()->create([...$item, 'product_name' => 'Wig', 'price' => '45', 'base_price' => '90', 'total' => '45', 'discount' => '5']);
        $order->items()->create([...$item, 'product_name' => 'Gift card', 'price' => '50', 'base_price' => '100', 'total' => '50', 'is_gift_card' => true]);

        return $order->refresh();
    }

    private function balance(): int
    {
        return app(Points::class)->balance($this->member);
    }

    public function test_an_order_earns_points_when_shipped_and_loses_them_when_refunded(): void
    {
        $order = $this->order();
        $this->assertSame(0, $this->balance());
        app(OrderService::class)->changeStatus($order, OrderStatus::Shipped);
        // 40 pounds are 80 dollars, at 2 points each.
        $this->assertSame(160, $this->balance());
        app(OrderService::class)->changeStatus($order, OrderStatus::Delivered);
        $this->assertSame(160, $this->balance());

        // New rules do not change what an old order earned.
        $this->program(['is_on' => false, 'points_per_unit' => '9']);
        app(OrderRefunds::class)->refund($order, 2500);
        $this->assertSame(120, $this->balance());
        app(OrderRefunds::class)->refund($order);
        $this->assertSame(0, $this->balance());
    }

    public function test_no_points_for_guests_cancelled_orders_or_while_it_is_off(): void
    {
        app(OrderService::class)->changeStatus($this->order(['customer_id' => null]), OrderStatus::Shipped);
        app(OrderService::class)->changeStatus($this->order(), OrderStatus::Cancelled);
        $this->program(['is_on' => false]);
        app(OrderService::class)->changeStatus($this->order(), OrderStatus::Shipped);
        $this->assertDatabaseCount('point_entries', 0);
    }

    public function test_points_are_swapped_for_a_code_that_works_once(): void
    {
        $this->actingAs($this->member, 'customer');
        $this->post('/account/rewards', ['points' => 100])->assertSessionHasErrors(['points' => 'You do not have enough points.']);
        app(Points::class)->adjust($this->member, 150, 'Hello', $this->userWith());
        $this->post('/account/rewards', ['points' => 1])->assertSessionHasErrors('points');
        $this->post('/account/rewards', ['points' => 100])->assertSessionHasNoErrors();
        $this->post('/account/rewards', ['points' => 100])->assertSessionHasErrors('points');

        $code = Discount::query()->sole();
        $this->assertSame([50, '5.00', '5.00', 1], [$this->balance(), $code->value, $code->minimum_subtotal, $code->usage_limit]);
        $this->get('/account/rewards')->assertInertia(fn ($page) => $page->where('balance', 50)->where('codes.0.code', $code->code)->count('entries.data', 2)->where('hasRewards', true));

        // It is spent, and it does not fill the store's own list of discounts.
        $this->order(['discount_id' => $code->id]);
        $this->get('/account/rewards')->assertInertia(fn ($page) => $page->count('codes', 0));
        $this->actingAs($this->userWith(SalesPermission::ManageDiscounts), 'web')->get('/admin/discounts')->assertInertia(fn ($page) => $page->count('discounts.data', 0));

        $this->program(['is_on' => false]);
        $this->get('/account/rewards')->assertNotFound();
        $this->post('/account/rewards', ['points' => 100])->assertSessionHasErrors('points');
    }

    public function test_the_program_and_the_points_are_managed_in_the_admin(): void
    {
        $points = "/admin/customers/{$this->member->id}/points";
        $rules = ['is_on' => true, 'points_per_unit' => '1.5', 'rewards' => [['points' => '200', 'amount' => '12'], ['points' => '100', 'amount' => '5']]];

        $this->actingAs($this->userWith(LoyaltyPermission::ManagePoints));
        $this->put('/admin/loyalty', $rules)->assertForbidden();
        $this->get($points)->assertOk();
        $this->post($points, ['points' => '0', 'note' => ''])->assertSessionHasErrors(['points', 'note']);
        $this->post($points, ['points' => '-20', 'note' => 'Mistake'])->assertSessionHasNoErrors();
        $this->assertSame(-20, $this->balance());

        $this->actingAs($this->userWith(LoyaltyPermission::ManageProgram));
        $this->post($points, ['points' => '20', 'note' => 'x'])->assertForbidden();
        $this->get('/admin/loyalty')->assertOk();
        $this->put('/admin/loyalty', [...$rules, 'rewards' => []])->assertSessionHasErrors('rewards');
        $this->put('/admin/loyalty', $rules)->assertSessionHasNoErrors();
        $this->assertEquals(['points' => 100, 'amount' => '5'], app(LoyaltyProgram::class)->rewards()[0]);

        // Saving the general settings leaves the program alone.
        app(StoreSettings::class)->update(['name' => 'Other']);
        $this->assertTrue(app(LoyaltyProgram::class)->isOn());
    }
}
