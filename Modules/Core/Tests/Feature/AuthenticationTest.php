<?php

namespace Modules\Core\Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Core\Models\AuditEvent;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_users_must_set_up_two_factor_before_using_the_admin(): void
    {
        $user = User::factory()->create();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect('/admin/security');
        $this->get('/admin/security')->assertRedirect('/admin/user/confirm-password');
        $this->post('/admin/user/confirm-password', ['password' => 'password']);

        $this->post('/admin/user/two-factor-authentication')->assertRedirect();
        $this->get('/admin/security')->assertInertia(fn ($page) => $page
            ->component('admin/Security')
            ->where('twoFactor.confirmed', false)
            ->whereNot('twoFactor.qrCodeSvg', null)
            ->has('twoFactor.recoveryCodes', 0));
        $this->get('/admin')->assertRedirect('/admin/security');

        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
        $this->post('/admin/user/confirmed-two-factor-authentication', ['code' => $code])->assertSessionHasNoErrors();

        $this->get('/admin')->assertOk();
        $this->get('/admin/security')->assertInertia(fn ($page) => $page->has('twoFactor.recoveryCodes', 8));
        $this->assertDatabaseHas('audit_events', ['event' => 'auth.two_factor_enabled', 'user_id' => $user->id]);
    }

    public function test_sign_in_asks_for_the_second_factor(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');
        $this->assertGuest();
        $this->post('/admin/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors();
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/admin/two-factor-challenge', ['code' => app(Google2FA::class)->getCurrentOtp('JBSWY3DPEHPK3PXP')]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_repeated_failed_sign_ins_are_blocked_and_recorded(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
        $this->assertSame(5, AuditEvent::query()->where('event', 'auth.login_failed')->count());
    }

    public function test_deactivated_users_are_signed_out(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_forgot_password_does_not_reveal_who_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->from('/admin/forgot-password')->post('/admin/forgot-password', ['email' => $user->email]);
        $knownStatus = session('status');
        $unknown = $this->from('/admin/forgot-password')->post('/admin/forgot-password', ['email' => 'nobody@example.com']);

        $known->assertSessionHasNoErrors()->assertRedirect('/admin/forgot-password');
        $unknown->assertSessionHasNoErrors()->assertRedirect('/admin/forgot-password');
        $this->assertSame($knownStatus, session('status'));
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_changing_a_password_keeps_the_current_session(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $this->put('/admin/user/password', [
            'current_password' => 'password',
            'password' => 'a-new-passphrase-1',
            'password_confirmation' => 'a-new-passphrase-1',
        ])->assertSessionHasNoErrors();

        $this->get('/admin')->assertOk();
        $this->assertDatabaseHas('audit_events', ['event' => 'auth.password_changed', 'user_id' => $user->id]);
    }

    public function test_the_console_creates_a_user_with_full_access(): void
    {
        $this->artisan('user:create')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', 'Owner@Example.com')
            ->expectsQuestion('Password (at least 12 characters, with letters and numbers)', 'long-passphrase-1')
            ->expectsQuestion('Name for the role with full access', 'Whatever I like')
            ->assertSuccessful();

        $this->assertTrue(User::query()->where('email', 'owner@example.com')->sole()->hasFullAccess());
    }
}
