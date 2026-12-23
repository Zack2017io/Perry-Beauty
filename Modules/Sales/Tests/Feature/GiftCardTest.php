<?php

namespace Modules\Sales\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Tests\CreatesUsers;
use Modules\Inventory\Enums\StockReason;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Services\StockService;
use Modules\Payments\Services\PaymentSettings;
use Modules\Payments\Tests\FakesStripe;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Enums\SalesPermission;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Discount;
use Modules\Sales\Models\GiftCard;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingZone;
use Modules\Sales\Notifications\GiftCardMail;
use Modules\Sales\Services\GiftCards;
use Modules\Sales\Services\OrderPayments;
use Tests\TestCase;

class GiftCardTest extends TestCase
{
    use CreatesProducts, CreatesUsers, FakesStripe, RefreshDatabase;

    private ProductVariant $wig;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->openCheckout();
        ShippingZone::query()->create(['name' => 'US', 'countries' => ['US']])->rates()->create(['name' => 'Standard', 'price' => '5']);
        $this->wig = $this->variant('20.00');
        app(StockService::class)->adjust($this->wig, StockLocation::query()->create(['name' => 'Shop']), StockReason::Received, 9);
    }

    private function variant(string $price, bool $isGiftCard = false): ProductVariant
    {
        $product = $this->product();
        $product->update(['status' => ProductStatus::Active, 'is_gift_card' => $isGiftCard]);
        $product->variants()->update(['price' => $price]);

        return $product->variants()->sole();
    }

    private function add(ProductVariant $variant, int $quantity = 1): void
    {
        $this->post("/bag/{$variant->id}", ['quantity' => $quantity])->assertSessionHasNoErrors();
        $this->withCookie('bag', Cart::query()->sole()->token);
    }

    private function card(string $value): GiftCard
    {
        return app(GiftCards::class)->issue($value, 'USD', 'ada@example.com');
    }

    private function applyCard(GiftCard $card)
    {
        return $this->post('/bag/discount', ['code' => strtolower($card->code)]);
    }

    private function checkout(string $total, array $changes = [])
    {
        return $this->post('/checkout', [
            'email' => 'ada@example.com',
            'address' => ['name' => 'Ada', 'line1' => '1 M St NW', 'city' => 'Washington', 'region' => 'DC', 'postal_code' => '20001', 'country' => 'US'],
            'shipping_rate_id' => ShippingZone::query()->first()->rates()->value('id'),
            'expected_total' => $total,
            'expected_currency' => 'USD',
            ...$changes,
        ]);
    }

    private function sentToStripe(): int
    {
        return array_sum(array_map(fn (array $line): int => $line['price_data']['unit_amount'] * $line['quantity'], end($this->sessions)['request']['line_items']));
    }

    private function refund(Order $order, string $amount)
    {
        return $this->actingAs($this->userWith(SalesPermission::RefundOrders))->post("/admin/orders/{$order->id}/refund", ['amount' => $amount]);
    }

    public function test_a_bought_gift_card_is_emailed_once_it_is_paid(): void
    {
        app(StoreSettings::class)->update(['gift_card_months' => 60]);
        $this->add($this->variant('50.00', isGiftCard: true), 2);
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('contents.isByEmail', true)->where('destinations.0.rates', [['name' => 'By email', 'delivery_estimate' => null, 'id' => 0, 'price' => '0.00']]));
        $this->checkout('100.00', ['shipping_rate_id' => 0])->assertSessionHasNoErrors();
        $this->assertSame('txcd_10502000', end($this->sessions)['request']['line_items'][0]['price_data']['product_data']['tax_code']);
        $this->assertSame(0, GiftCard::query()->count());

        $this->payAtStripe();
        $order = Order::query()->sole();
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.status', 'delivered')->where('message', config('messages.order_gift_cards.text')));

        $cards = GiftCard::query()->get();
        $this->assertSame([['50.00', '50.00'], ['USD', 'USD']], [$cards->pluck('balance')->all(), $cards->pluck('currency')->all()]);
        $this->assertSame(now()->addMonths(60)->toDateString(), $cards[0]->expires_on->toDateString());
        $this->assertNotSame($cards[0]->code, $cards[1]->code);
        Notification::assertSentOnDemandTimes(GiftCardMail::class, 1);
        Notification::assertSentOnDemand(GiftCardMail::class, fn (GiftCardMail $mail, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'ada@example.com'
            && $cards->every(fn (GiftCard $card): bool => str_contains(implode($mail->toMail($to)->introLines), $card->code)));

        // The code itself is nowhere to be read.
        $this->assertDatabaseMissing('gift_cards', ['code' => $cards[0]->code]);
        $this->assertStringNotContainsString($cards[0]->code, AuditEvent::query()->get()->toJson());

        // A full refund switches the cards off, unless one was used.
        $cards[0]->update(['balance' => '49.00']);
        $this->refund($order, '100')->assertSessionHasErrors('refund');
        $this->assertSame(0, $this->refundedCents);
        $cards[0]->update(['balance' => '50.00']);
        $this->refund($order, '100')->assertSessionHasNoErrors();
        $this->assertSame([10000, 0], [$this->refundedCents, GiftCard::query()->where('is_active', true)->count()]);
    }

    public function test_a_gift_card_pays_its_part_and_stripe_the_rest(): void
    {
        $card = $this->card('30.00');
        $this->add($this->wig, 2);
        $this->applyCard($card)->assertSessionHasNoErrors();
        $this->get('/checkout')->assertInertia(fn ($page) => $page->where('contents.giftCard', ['lastFour' => $card->last_four, 'available' => '30.00', 'problem' => null]));

        $this->checkout('45.00')->assertRedirect('https://checkout.stripe.com/cs_1');
        $this->assertSame([1500, '0.00'], [$this->sentToStripe(), $card->refresh()->balance]);

        // Going back returns the money to the card.
        $this->get('/bag');
        $this->assertSame([0, '30.00'], [Order::query()->count(), $card->refresh()->balance]);

        $this->checkout('45.00');
        $this->payAtStripe();
        $order = Order::query()->sole();
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.total', '45.00')->where('order.gift_card_total', '30.00')->where('order.giftCardLastFour', $card->last_four));
        $this->assertNull(Cart::query()->sole()->gift_card_id);

        // Refunds go to the payment first and then to the card.
        $this->refund($order, '20')->assertSessionHasNoErrors();
        $this->assertSame([1500, '5.00'], [$this->refundedCents, $card->refresh()->balance]);
        $this->refund($order, '25.01')->assertSessionHasErrors('refund');
        $this->actingAs($this->userWith(SalesPermission::ManageOrders))->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame([1500, '30.00', '45.00'], [$this->refundedCents, $card->refresh()->balance, $order->refresh()->refunded_total]);
    }

    public function test_a_gift_card_that_covers_everything_skips_stripe(): void
    {
        $card = $this->card('100.00');
        $this->add($this->wig);
        $this->applyCard($card);
        $this->checkout('25.00')->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame([[], OrderStatus::Placed, '75.00'], [$this->sessions, $order->status, $card->refresh()->balance]);

        $this->actingAs($this->userWith(SalesPermission::ManageOrders))->put("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame('100.00', $card->refresh()->balance);
    }

    public function test_stripe_is_never_asked_for_less_than_it_charges(): void
    {
        $card = $this->card('24.90');
        $this->add($this->wig);
        $this->applyCard($card);
        $this->checkout('25.00')->assertSessionHasNoErrors();
        $this->assertSame([50, '0.40'], [$this->sentToStripe(), $card->refresh()->balance]);
    }

    public function test_a_gift_card_is_converted_and_every_cent_comes_back(): void
    {
        app(StoreSettings::class)->update(['exchange_rates' => ['GBP' => '0.73']]);
        $this->withCookie('currency', 'GBP');
        $card = $this->card('10.01');
        $this->add($this->wig);
        $this->applyCard($card);
        // 20.00 and 5.00 dollars are 14.60 and 3.65 pounds. The card is worth 7.30.
        $this->checkout('18.25', ['expected_currency' => 'GBP'])->assertSessionHasNoErrors();
        $this->assertSame([1095, '0.00'], [$this->sentToStripe(), $card->refresh()->balance]);

        $this->payAtStripe();
        $order = Order::query()->sole();
        $this->get("/orders/{$order->token}");

        foreach (['10.95', '3.33', '3.97'] as $amount) {
            $this->refund($order, $amount)->assertSessionHasNoErrors();
        }

        $this->assertSame([1095, '10.01'], [$this->refundedCents, $card->refresh()->balance]);
    }

    public function test_sales_tax_is_due_on_the_whole_order(): void
    {
        app(PaymentSettings::class)->save(true, null, collectsTax: true);
        $this->taxCents = 150;
        $card = $this->card('20.00');
        $this->add($this->wig);
        $this->applyCard($card);

        $address = ['name' => 'Ada', 'line1' => '1 M St NW', 'city' => 'Washington', 'country' => 'US'];
        $this->checkout('25.00', ['address' => $address])->assertSessionHasErrors('address.postal_code');
        $this->assertSame([0, '20.00'], [Order::query()->count(), $card->refresh()->balance]);

        $this->checkout('25.00')->assertSessionHasNoErrors();
        $this->assertSame([2000, 500], array_map(intval(...), array_column($this->taxRequests['tax/calculations']['line_items'], 'amount')));
        $this->assertSame([650, false], [$this->sentToStripe(), isset(end($this->sessions)['request']['automatic_tax'])]);
        $this->assertArrayNotHasKey('tax/transactions/create_from_calculation', $this->taxRequests);

        $this->taxCents = 0;
        $this->payAtStripe();
        $order = Order::query()->sole();
        $this->get("/orders/{$order->token}")->assertInertia(fn ($page) => $page->where('order.tax_total', '1.50')->where('order.total', '26.50'));
        $this->assertSame($order->token, $this->taxRequests['tax/transactions/create_from_calculation']['reference']);

        $this->refund($order, '26.50')->assertSessionHasNoErrors();
        $this->assertSame(-2650, (int) $this->taxRequests['tax/transactions/create_reversal']['flat_amount']);
        $this->assertSame([650, '20.00'], [$this->refundedCents, $card->refresh()->balance]);
    }

    public function test_gift_cards_that_cannot_be_used(): void
    {
        $card = $this->card('30.00');
        $giftCard = $this->variant('50.00', isGiftCard: true);
        $this->add($giftCard);
        $this->applyCard($card)->assertSessionHasErrors(['code' => 'A gift card cannot buy another gift card.']);

        // A discount would sell money for less.
        Discount::query()->create(['name' => 'Sale', 'code' => null, 'kind' => 'percentage', 'value' => 50, 'product_ids' => [], 'collection_ids' => [], 'is_active' => true]);
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('contents.discount.amount', '0.00'));
        Discount::query()->delete();

        // With something else in the bag the card pays only for that.
        $this->add($this->wig);
        $this->applyCard($card)->assertSessionHasNoErrors();
        $this->checkout('75.00')->assertSessionHasNoErrors();
        $this->assertSame([5000, '5.00'], [$this->sentToStripe(), $card->refresh()->balance]);
        app(OrderPayments::class)->leave(Cart::query()->sole());

        // One that stops working between the bag and the payment is refused, and nothing is held.
        foreach ([['is_active' => false], ['is_active' => true, 'expires_on' => now()->subDays(3)], ['expires_on' => null, 'balance' => '0']] as $change) {
            $card->update($change);
            $this->applyCard($card)->assertSessionHasErrors('code');
            $this->checkout('75.00')->assertSessionHasErrors('bag');
            $this->assertSame(0, Order::query()->count());
        }

        $card->update(['balance' => '30.00', 'expires_on' => now()]);
        $this->applyCard($card)->assertSessionHasNoErrors();
        $this->delete('/bag/gift-card');
        $this->assertNull(Cart::query()->sole()->gift_card_id);
    }

    public function test_gift_cards_are_given_and_changed_in_the_admin(): void
    {
        $this->actingAs($this->userWith())->get('/admin/gift-cards')->assertForbidden();
        $this->post('/admin/gift-cards', ['value' => '25', 'email' => 'bo@example.com'])->assertForbidden();

        $this->actingAs($this->userWith(SalesPermission::ManageGiftCards));
        $this->post('/admin/gift-cards', ['value' => '-1', 'email' => 'bo@example.com'])->assertSessionHasErrors('value');
        $this->post('/admin/gift-cards', ['value' => '25', 'email' => 'bo@example.com'])->assertSessionHasNoErrors();
        $card = GiftCard::query()->sole();
        $this->get('/admin/gift-cards?search='.$card->last_four)->assertInertia(fn ($page) => $page->count('cards.data', 1)->missing('cards.data.0.code'));
        $this->get("/admin/gift-cards/{$card->id}/edit")->assertOk()->assertDontSee($card->code);

        $this->put("/admin/gift-cards/{$card->id}", ['email' => 'cy@example.com', 'is_active' => true, 'expires_on' => '2040-01-31'])->assertSessionHasNoErrors();
        $this->post("/admin/gift-cards/{$card->id}/send")->assertSessionHasNoErrors();
        Notification::assertSentOnDemand(GiftCardMail::class, fn (GiftCardMail $mail, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'cy@example.com'
            && str_contains(implode($mail->toMail($to)->introLines), 'January 31, 2040'));
    }
}
