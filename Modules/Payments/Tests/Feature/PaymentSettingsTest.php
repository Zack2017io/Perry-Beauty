<?php

namespace Modules\Payments\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Setting;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Tests\CreatesUsers;
use Modules\Payments\Enums\PaymentPermission;
use Modules\Payments\Services\PaymentSettings;
use Modules\Payments\Tests\FakesStripe;
use Tests\TestCase;

class PaymentSettingsTest extends TestCase
{
    use CreatesUsers, FakesStripe, RefreshDatabase;

    private function signIn(User $user): void
    {
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_the_key_is_saved_encrypted_and_never_shown(): void
    {
        $this->openCheckout();
        Setting::query()->where('key', 'payments')->delete();
        $this->signIn($this->userWith(PaymentPermission::ManagePayments));
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('bag.canCheckout', false));

        $this->put('/admin/payments', ['is_on' => true, 'secret_key' => 'sk_test_abcdefghijkl'])->assertSessionHasNoErrors();
        $this->get('/bag')->assertInertia(fn ($page) => $page->where('bag.canCheckout', true));

        $page = $this->get('/admin/payments')->assertInertia(fn ($page) => $page->where('keyHint', 'sk_test_…ijkl')->where('isOpen', true));
        $this->assertStringNotContainsString('abcdefghijkl', $page->getContent());
        $this->assertStringNotContainsString('abcdefghijkl', Setting::query()->get()->toJson().AuditEvent::query()->get()->toJson());

        // An empty key keeps the saved one.
        $this->put('/admin/payments', ['is_on' => false, 'secret_key' => ''])->assertSessionHasNoErrors();
        $this->assertSame(['sk_test_abcdefghijkl', false], [app(PaymentSettings::class)->secretKey(), app(PaymentSettings::class)->isOpen()]);
    }

    public function test_a_key_stripe_refuses_is_not_saved(): void
    {
        $this->openCheckout();
        $this->signIn($this->userWith(PaymentPermission::ManagePayments));

        foreach (['pk_test_public', 'sk_test_unknown'] as $key) {
            $this->from('/admin/payments')->put('/admin/payments', ['is_on' => true, 'secret_key' => $key])->assertSessionHasErrors('secret_key');
            $this->assertArrayNotHasKey('secret_key', session()->getOldInput());
        }

        $this->assertSame('sk_test_abcdefghijkl', app(PaymentSettings::class)->secretKey());
    }

    public function test_checkout_stays_closed_when_nobody_could_really_pay(): void
    {
        $this->openCheckout();
        $settings = app(PaymentSettings::class);
        $this->assertTrue($settings->isOpen());

        app()->detectEnvironment(fn (): string => 'production');
        $this->assertFalse($settings->isOpen());
        $settings->save(true, 'rk_live_abcdefghijkl');
        $this->assertTrue($settings->isOpen());

        app(StoreSettings::class)->update(['default_currency' => 'JPY']);
        $this->assertFalse($settings->isOpen());

        app(StoreSettings::class)->update(['default_currency' => 'USD']);
        Setting::query()->find('payments')->update(['value' => ['is_on' => true, 'secret_key' => 'unreadable']]);
        $this->assertFalse($settings->isOpen());
    }

    public function test_payments_need_their_permission_and_a_confirmed_password(): void
    {
        $this->actingAs($this->userWith(PaymentPermission::ManagePayments))->get('/admin/payments')->assertRedirect('/admin/user/confirm-password');
        $this->signIn($this->userWith());
        $this->get('/admin/payments')->assertForbidden();
        $this->put('/admin/payments', ['is_on' => true])->assertForbidden();
    }

    public function test_sales_tax_can_be_collected_only_once_stripe_tax_is_ready(): void
    {
        $this->openCheckout();
        $this->signIn($this->userWith(PaymentPermission::ManagePayments));

        $this->isTaxReady = false;
        $this->put('/admin/payments', ['is_on' => true, 'collects_tax' => true])->assertSessionHasErrors('collects_tax');
        $this->assertFalse(app(PaymentSettings::class)->collectsTax());

        $this->isTaxReady = true;
        $this->put('/admin/payments', ['is_on' => true, 'collects_tax' => true])->assertSessionHasNoErrors();
        $this->get('/admin/payments')->assertInertia(fn ($page) => $page->where('collectsTax', true));
    }
}
