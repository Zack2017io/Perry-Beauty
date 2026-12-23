<?php

namespace Modules\Groups\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Core\Models\Setting;
use Modules\Core\Tests\CreatesUsers;
use Modules\Customers\Models\Customer;
use Modules\Groups\Enums\GroupPermission;
use Modules\Groups\Models\CustomerGroup;
use Modules\Groups\Models\GroupMember;
use Modules\Groups\Notifications\GroupMail;
use Modules\Payments\Tests\FakesStripe;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Discount;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingZone;
use Modules\Sales\Services\OrderPayments;
use Tests\TestCase;

class GroupTest extends TestCase
{
    use CreatesProducts, CreatesUsers, FakesStripe, RefreshDatabase;

    private Customer $ada;

    private ProductVariant $wig;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('local');
        $this->openCheckout();
        Setting::query()->updateOrCreate(['key' => 'disabled_modules'], ['value' => ['inventory']]);
        ShippingZone::query()->create(['name' => 'US', 'countries' => ['US']])->rates()->create(['name' => 'Standard', 'price' => '10']);
        $product = $this->product();
        $product->update(['status' => ProductStatus::Active]);
        $product->variants()->update(['price' => '100']);
        $this->wig = $product->variants()->sole();
        $this->ada = Customer::query()->create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'correct-horse-1']);
    }

    /** @param  array<string, mixed>  $changes */
    private function group(array $changes = []): CustomerGroup
    {
        return CustomerGroup::query()->create([
            'name' => 'Wholesale', 'is_open' => true, 'questions' => [], 'allows_discounts' => false,
            'tiers' => [['quantity' => 1, 'percentage' => '10'], ['quantity' => 5, 'percentage' => '25.5']], ...$changes,
        ]);
    }

    private function join(CustomerGroup $group): void
    {
        GroupMember::query()->create(['customer_id' => $this->ada->id, 'customer_group_id' => $group->id, 'status' => ApplicationStatus::Approved, 'answers' => []]);
        $this->actingAs($this->ada, 'customer');
    }

    private function assertBag(string $subtotal, bool $isReady): void
    {
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('contents.subtotal', $subtotal)->where('contents.isReady', $isReady));
    }

    private function setQuantity(int $quantity): void
    {
        $this->put("/bag/{$this->wig->id}", ['quantity' => $quantity])->assertSessionHasNoErrors();
    }

    private function assertShopPrice(string $price): void
    {
        $this->get("/products/{$this->wig->product->slug}")->assertInertia(fn ($page) => $page->where('product.variants.0.price', $price));
    }

    public function test_a_customer_applies_with_a_document_and_is_approved(): void
    {
        $group = $this->group(['questions' => [
            ['label' => 'Your salon', 'type' => 'text', 'is_required' => true],
            ['label' => 'License', 'type' => 'file', 'is_required' => true],
        ]]);
        $url = '/account/groups/wholesale';
        $this->get('/groups/wholesale')->assertOk();
        $this->post($url)->assertRedirect('/account/login');
        $this->actingAs($this->ada, 'customer');
        $this->post($url, ['answers' => ['', UploadedFile::fake()->create('virus.php', 1, 'text/x-php')]])->assertSessionHasErrors(['answers.0', 'answers.1']);
        $this->post($url, ['answers' => ['Braids', UploadedFile::fake()->create('license.pdf', 10, 'application/pdf')]])->assertSessionHasNoErrors()->assertRedirect('/account/group');
        $this->post($url, ['answers' => ['Braids', UploadedFile::fake()->create('license.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('answers');
        $this->assertShopPrice('100.00');
        $this->get('/account/order-form')->assertNotFound();

        $member = GroupMember::query()->sole();
        $path = $member->answers[1]['value'];
        Storage::disk('local')->assertExists($path);
        $admin = "/admin/group-members/{$member->id}";
        $this->actingAs($this->userWith(GroupPermission::ManageGroups), 'web')->get($admin)->assertForbidden();
        $this->actingAs($this->userWith(GroupPermission::ManageMembers), 'web');
        $this->get($admin)->assertDontSee($path, false)->assertInertia(fn ($page) => $page->where('member.answers.1.value', true));
        $this->get("{$admin}/files/1")->assertDownload();
        $this->get("{$admin}/files/0")->assertNotFound();
        $this->get('/admin/groups')->assertForbidden();
        $this->put($admin, ['customer_group_id' => $group->id])->assertSessionHasNoErrors();
        // Through the queue and back, as in real life.
        Notification::assertSentTo($this->ada, GroupMail::class, fn (GroupMail $mail): bool => unserialize(serialize($mail))->toMail($this->ada)->introLines === ['Welcome to Wholesale. Sign in to see your prices.']);

        $this->assertShopPrice('90.00');
        $this->delete($admin);
        $this->assertShopPrice('100.00');
    }

    public function test_a_closed_group_takes_no_applications(): void
    {
        $this->group(['is_open' => false]);
        $this->get('/groups/wholesale')->assertNotFound();
        $this->actingAs($this->ada, 'customer')->post('/account/groups/wholesale')->assertNotFound();
    }

    public function test_members_pay_less_for_more_and_must_meet_the_minimums(): void
    {
        $this->join($group = $this->group(['minimum_quantity' => 2, 'minimum_subtotal' => '200']));
        $this->post('/bag/items', ['quantities' => [$this->wig->id => 1]])->assertRedirect('/bag');
        $this->withCookie('bag', Cart::query()->sole()->token);
        $this->assertBag('0.00', false);
        $this->setQuantity(2);
        $this->assertBag('180.00', false);
        $this->setQuantity(5);
        $this->assertBag('372.50', true);

        // The lower of the fixed price and the percentage counts.
        $rule = $group->products()->create(['product_id' => $this->wig->product_id, 'tiers' => [], 'prices' => [$this->wig->id => '80']]);
        $this->assertShopPrice('80.00');
        $this->assertBag('372.50', true);
        $rule->update(['tiers' => [['quantity' => 5, 'percentage' => '50']], 'minimum_quantity' => 6]);
        $this->assertBag('0.00', false);
        $this->setQuantity(6);
        $this->assertBag('300.00', true);
    }

    public function test_the_server_refuses_to_order_below_the_minimum_and_an_order_keeps_the_group(): void
    {
        $this->join($group = $this->group(['minimum_subtotal' => '500']));
        $this->post("/bag/{$this->wig->id}", ['quantity' => 5]);
        $this->withCookie('bag', Cart::query()->sole()->token);
        $order = [
            'email' => 'ada@example.com', 'address' => ['name' => 'Ada', 'line1' => '1 M St', 'city' => 'Washington', 'country' => 'US'],
            'shipping_rate_id' => ShippingZone::query()->first()->rates()->value('id'), 'expected_total' => '382.50', 'expected_currency' => 'USD',
        ];
        $this->post('/checkout', $order);
        $this->assertSame(0, Order::query()->count());

        $group->update(['minimum_subtotal' => null]);
        $this->post('/checkout', $order)->assertSessionHasNoErrors();
        $this->payAtStripe();
        app(OrderPayments::class)->sync($placed = Order::query()->sole());
        $this->assertSame(['Wholesale', '382.50', '74.50'], [$placed->refresh()->customer_group, $placed->total, $placed->items->sole()->price]);

        $this->post("/orders/{$placed->token}/again")->assertRedirect('/bag');
        $this->assertSame(5, Cart::query()->latest('id')->first()->items()->sum('quantity'));
        $this->get('/account/order-form')->assertInertia(fn ($page) => $page->where('products.data.0.variants.0.price', '90.00'));
    }

    public function test_discounts_work_for_members_only_when_the_group_allows_it(): void
    {
        Discount::query()->create(['name' => 'Sale', 'code' => 'SALE', 'kind' => 'percentage', 'value' => '10', 'is_active' => true, 'product_ids' => [], 'collection_ids' => []]);
        $this->join($group = $this->group());
        $this->post("/bag/{$this->wig->id}", ['quantity' => 1]);
        $this->withCookie('bag', Cart::query()->sole()->token);
        $this->post('/bag/discount', ['code' => 'SALE'])->assertSessionHasErrors();
        $group->update(['allows_discounts' => true]);
        $this->post('/bag/discount', ['code' => 'SALE'])->assertSessionHasNoErrors();
    }

    public function test_gift_cards_keep_their_full_price(): void
    {
        $this->wig->product->update(['is_gift_card' => true]);
        $this->join($this->group(['minimum_quantity' => 5]));
        $this->assertShopPrice('100.00');
        $this->post("/bag/{$this->wig->id}", ['quantity' => 1]);
        $this->withCookie('bag', Cart::query()->sole()->token);
        $this->assertBag('100.00', true);
    }

    public function test_groups_are_set_in_the_admin(): void
    {
        $this->actingAs($this->userWith(GroupPermission::ManageGroups), 'web');
        $values = [
            'name' => 'Pro', 'intro' => '', 'is_open' => true, 'questions' => [['label' => 'Salon', 'type' => 'text', 'is_required' => true]],
            'tiers' => [['quantity' => '10', 'percentage' => '20'], ['quantity' => '1', 'percentage' => '5']],
            'minimum_quantity' => '3', 'minimum_subtotal' => '', 'allows_discounts' => false,
        ];
        $this->post('/admin/groups', [...$values, 'tiers' => [['quantity' => 1, 'percentage' => '101']]])->assertSessionHasErrors('tiers.0.percentage');
        $this->post('/admin/groups', $values)->assertSessionHasNoErrors();
        $group = CustomerGroup::query()->sole();
        $this->assertSame([[1, 10], 3], [array_column($group->tiers, 'quantity'), $group->minimum_quantity]);

        $url = "/admin/groups/{$group->id}/products/{$this->wig->product_id}";
        $rule = ['tiers' => [], 'minimum_quantity' => '', 'prices' => [$this->wig->id => '70']];
        $this->put($url, [...$rule, 'prices' => [$this->wig->id + 999 => '1']])->assertSessionHasErrors('prices');
        $this->put($url, $rule)->assertSessionHasNoErrors();
        $this->get($url)->assertInertia(fn ($page) => $page->where("rule.prices.{$this->wig->id}", '70'));
        $this->put($url, [...$rule, 'prices' => [$this->wig->id => '']])->assertSessionHasNoErrors();
        $this->assertSame(0, $group->products()->count());

        $this->join($group);
        $this->delete("/admin/groups/{$group->id}")->assertStatus(409);
    }
}
