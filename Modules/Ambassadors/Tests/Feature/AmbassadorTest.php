<?php

namespace Modules\Ambassadors\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Ambassadors\Enums\AmbassadorPermission;
use Modules\Ambassadors\Models\Ambassador;
use Modules\Ambassadors\Models\AmbassadorAsset;
use Modules\Ambassadors\Models\Referral;
use Modules\Ambassadors\Notifications\AmbassadorMail;
use Modules\Ambassadors\Services\AmbassadorProgram;
use Modules\Ambassadors\Services\Ambassadors;
use Modules\Ambassadors\Services\Payouts;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Models\Setting;
use Modules\Core\Tests\CreatesUsers;
use Modules\Customers\Models\Customer;
use Modules\Payments\Tests\FakesStripe;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingZone;
use Modules\Sales\Services\OrderPayments;
use Modules\Sales\Services\OrderRefunds;
use Modules\Sales\Services\OrderService;
use Tests\TestCase;

class AmbassadorTest extends TestCase
{
    use CreatesProducts, CreatesUsers, FakesStripe, RefreshDatabase;

    private Customer $ada;

    private ProductVariant $wig;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->openCheckout();
        Setting::query()->updateOrCreate(['key' => 'disabled_modules'], ['value' => ['inventory']]);
        $this->program();
        ShippingZone::query()->create(['name' => 'US', 'countries' => ['US']])->rates()->create(['name' => 'Standard', 'price' => '10']);
        $product = $this->product();
        $product->update(['status' => ProductStatus::Active]);
        $product->variants()->update(['price' => '100']);
        $this->wig = $product->variants()->sole();
        $this->ada = Customer::query()->create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'correct-horse-1']);
    }

    private function program(array $changes = []): void
    {
        app(AmbassadorProgram::class)->update([
            'is_on' => true, 'intro' => 'Join us', 'commission_percentage' => '15', 'discount_percentage' => '10', 'link_days' => 30, 'days_to_wait' => 14, 'minimum_payout' => '25', ...$changes,
        ]);
    }

    private function ambassador(): Ambassador
    {
        app(Ambassadors::class)->apply($this->ada, ['profiles' => 'https://example.com/ada', 'about' => 'Hi']);
        $ambassador = Ambassador::query()->sole();
        app(Ambassadors::class)->approve($ambassador, 'ADA10', null);

        return $ambassador;
    }

    /** A paid order. */
    private function order(string $total, ?string $code = null, string $email = 'bo@example.com'): Order
    {
        $this->post("/bag/{$this->wig->id}", ['quantity' => 1])->assertSessionHasNoErrors();
        $this->withCookie('bag', Cart::query()->latest('id')->first()->token);

        if ($code) {
            $this->post('/bag/discount', ['code' => $code])->assertSessionHasNoErrors();
        }

        $this->post('/checkout', [
            'email' => $email, 'address' => ['name' => 'Bo', 'line1' => '1 M St', 'city' => 'Washington', 'country' => 'US'],
            'shipping_rate_id' => ShippingZone::query()->first()->rates()->value('id'), 'expected_total' => $total, 'expected_currency' => 'USD',
        ])->assertSessionHasNoErrors();
        $this->payAtStripe();
        $order = Order::query()->latest('id')->first();
        app(OrderPayments::class)->sync($order);

        return $order->refresh();
    }

    /** @return array<string, string> */
    private function balances(Ambassador $ambassador): array
    {
        return array_slice(app(Payouts::class)->balances($ambassador), 0, 3);
    }

    public function test_a_customer_applies_and_is_approved_with_a_code_and_a_link(): void
    {
        $this->get('/ambassadors')->assertInertia(fn ($page) => $page->where('intro', 'Join us'));
        $this->post('/account/ambassador', [])->assertRedirect('/account/login');
        $this->actingAs($this->ada, 'customer');
        $this->post('/account/ambassador', ['profiles' => ''])->assertSessionHasErrors(['profiles', 'about']);
        $this->post('/account/ambassador', ['profiles' => 'x', 'about' => 'y'])->assertSessionHasNoErrors();
        $this->post('/account/ambassador', ['profiles' => 'x', 'about' => 'y'])->assertSessionHasErrors('about');
        $this->get('/account/ambassador')->assertInertia(fn ($page) => $page->where('status', 'applied')->where('work', null));
        $url = '/admin/ambassadors/'.Ambassador::query()->sole()->id;

        $this->actingAs($this->userWith(), 'web')->put($url, ['code' => 'ada10'])->assertForbidden();
        $this->actingAs($this->userWith(AmbassadorPermission::ManageAmbassadors), 'web');
        $this->get('/admin/ambassadors?status=applied')->assertInertia(fn ($page) => $page->count('ambassadors.data', 1));
        $this->put($url, ['code' => 'a b'])->assertSessionHasErrors('code');
        $this->put($url, ['code' => 'ada10', 'commission_percentage' => '20'])->assertSessionHasNoErrors();
        Notification::assertSentToTimes($this->ada, AmbassadorMail::class, 1);
        // Saving again changes the code of the same discount and sends nothing.
        $this->put($url, ['code' => 'ada20', 'commission_percentage' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('discounts', 1);
        $this->assertDatabaseHas('discounts', ['code' => 'ADA20', 'value' => 10, 'is_active' => true]);
        Notification::assertSentToTimes($this->ada, AmbassadorMail::class, 1);
        $this->get('/account/ambassador')->assertInertia(fn ($page) => $page->where('work.code', 'ADA20')->where('work.percentage', '15')->where('hasAmbassadors', true));

        $this->delete($url)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('discounts', ['code' => 'ADA20', 'is_active' => false]);
        $this->get('/account/ambassador')->assertInertia(fn ($page) => $page->where('status', 'ended'));
    }

    public function test_an_order_with_the_code_brings_commission_that_is_paid_once(): void
    {
        $ambassador = $this->ambassador();
        $order = $this->order('100.00', 'ada10');
        $this->assertSame(['0.00', '0.00', '0.00'], array_values($this->balances($ambassador)));

        // New rules do not change orders that were already made.
        $this->program(['commission_percentage' => '50']);
        app(OrderService::class)->changeStatus($order, OrderStatus::Shipped);
        app(OrderService::class)->changeStatus($order, OrderStatus::Delivered);
        // 15% of 100 less 10% discount, without delivery.
        $this->assertSame(['0.00', '13.50', '0.00'], array_values($this->balances($ambassador)));

        $this->travel(15)->days();
        $this->assertSame(['13.50', '0.00', '0.00'], array_values($this->balances($ambassador)));
        $url = "/admin/ambassadors/{$ambassador->id}/payouts";
        $this->actingAs($this->userWith(AmbassadorPermission::ManageAmbassadors))->post($url, ['amount' => '13.50'])->assertForbidden();
        $this->actingAs($this->userWith(AmbassadorPermission::ManageAmbassadors, AmbassadorPermission::PayAmbassadors));
        $this->post($url, ['amount' => '13.00'])->assertSessionHasErrors('amount');
        $this->post($url, ['amount' => '13.50', 'reference' => 'PP-1'])->assertSessionHasNoErrors();
        $this->post($url, ['amount' => '13.50'])->assertSessionHasErrors('amount');
        $this->assertSame(['0.00', '0.00', '13.50'], array_values($this->balances($ambassador)));

        // A refund after the payout is taken from what comes next.
        app(OrderRefunds::class)->refund($order, 5000);
        $this->assertSame(['-6.75', '0.00', '13.50'], array_values($this->balances($ambassador)));
    }

    public function test_a_link_brings_commission_but_not_for_own_orders(): void
    {
        $ambassador = $this->ambassador();
        $this->get('/r/nobody')->assertRedirect('/')->assertCookieMissing('ref');
        $this->get('/r/ada10?to=/products')->assertRedirect('/products')->assertCookie('ref', 'ADA10');
        $this->get('/r/ada10?to=//evil.example')->assertRedirect('/');
        $this->get('/r/ada10?to=https://evil.example')->assertRedirect('/');

        $this->withCookie('ref', 'ADA10');
        $this->order('110.00', email: 'ADA@example.com');
        $this->assertSame(0, Referral::query()->count());
        $this->order('110.00');
        $this->assertSame('link', Referral::query()->sole()->via);

        app(Ambassadors::class)->stop($ambassador->refresh());
        $this->order('110.00');
        $this->assertSame(1, Referral::query()->count());
    }

    public function test_a_cancelled_order_brings_nothing(): void
    {
        $ambassador = $this->ambassador();
        app(OrderService::class)->changeStatus($this->order('100.00', 'ada10'), OrderStatus::Cancelled);
        $this->assertDatabaseCount('commission_entries', 0);
        $this->assertSame('0.00', $this->balances($ambassador)['waiting']);
    }

    public function test_the_rules_and_files_are_set_in_the_admin(): void
    {
        Storage::fake('local');
        $rules = ['is_on' => true, 'intro' => '', 'commission_percentage' => '12.5', 'discount_percentage' => '', 'link_days' => '7', 'days_to_wait' => '0', 'minimum_payout' => '10'];
        $this->actingAs($this->userWith(AmbassadorPermission::ManageAmbassadors))->put('/admin/ambassadors/program', $rules)->assertForbidden();
        $this->actingAs($this->userWith(AmbassadorPermission::ManageProgram));
        $this->put('/admin/ambassadors/program', [...$rules, 'commission_percentage' => '101'])->assertSessionHasErrors('commission_percentage');
        $this->put('/admin/ambassadors/program', $rules)->assertSessionHasNoErrors();
        $this->assertSame(7, app(AmbassadorProgram::class)->rules()['link_days']);

        $this->post('/admin/ambassadors/assets', ['name' => 'Bad', 'file' => UploadedFile::fake()->createWithContent('x.html', '<script>')])->assertSessionHasErrors('file');
        $this->post('/admin/ambassadors/assets', ['name' => 'Logo', 'file' => UploadedFile::fake()->image('x.png')])->assertSessionHasNoErrors();
        $this->get('/admin/ambassadors/program')->assertInertia(fn ($page) => $page->where('assets.0.name', 'Logo'));
        $asset = AmbassadorAsset::query()->sole();

        // Without a discount there is only a link. Files are for approved ambassadors.
        $this->actingAs($this->ada, 'customer');
        $this->get("/account/ambassador/assets/{$asset->id}")->assertNotFound();
        $ambassador = $this->ambassador();
        $this->assertNull($ambassador->discount_id);
        $this->get("/account/ambassador/assets/{$asset->id}")->assertDownload('Logo.png');

        $this->put('/account/ambassador', ['payout_details' => 'pay@example.com'])->assertSessionHasNoErrors();
        $this->assertSame('pay@example.com', $ambassador->refresh()->payout_details);
        $this->assertStringNotContainsString('pay@', DB::table('ambassadors')->value('payout_details'));
        $this->actingAs($this->userWith(AmbassadorPermission::ManageAmbassadors), 'web')->get("/admin/ambassadors/{$ambassador->id}")->assertInertia(fn ($page) => $page->where('ambassador.payoutDetails', null));

        $this->actingAs($this->userWith(AmbassadorPermission::ManageProgram), 'web')->delete("/admin/ambassadors/assets/{$asset->id}");
        Storage::disk('local')->assertMissing($asset->path);
    }
}
