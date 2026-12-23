<?php

namespace Modules\Customers\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Modules\Core\Tests\CreatesUsers;
use Modules\Customers\Enums\CustomerPermission;
use Modules\Customers\Models\Customer;
use Modules\Customers\Notifications\ResetCustomerPassword;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private const PASSWORD = 'correct-horse-1';

    private function customer(string $email = 'ada@example.com'): Customer
    {
        return Customer::query()->create(['name' => 'Ada', 'email' => $email, 'password' => self::PASSWORD]);
    }

    /** @return array<string, string> */
    private function address(array $changes = []): array
    {
        return ['name' => 'Ada', 'line1' => '1 High St', 'line2' => '', 'city' => 'London', 'region' => '', 'postal_code' => 'N1', 'country' => 'GB', 'phone' => '', ...$changes];
    }

    public function test_someone_can_register_sign_out_and_sign_in(): void
    {
        $input = ['name' => 'Ada', 'email' => 'Ada@Example.com', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
        $this->post('/account/register', $input)->assertRedirect('/account');
        $this->assertAuthenticated('customer');
        $this->assertDatabaseHas('customers', ['email' => 'ada@example.com']);

        $this->post('/account/logout')->assertRedirect('/');
        $this->assertGuest('customer');

        $this->post('/account/login', ['email' => 'ada@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/account/login', ['email' => 'ADA@example.com', 'password' => self::PASSWORD])->assertRedirect('/account');
        $this->post('/account/register', $input)->assertSessionHasErrors('email');
    }

    public function test_another_customer_can_sign_in_on_the_same_browser(): void
    {
        $this->customer();
        $this->customer('eve@example.com');

        foreach (['ada@example.com', 'eve@example.com'] as $email) {
            $this->post('/account/login', ['email' => $email, 'password' => self::PASSWORD]);
            $this->get('/account')->assertOk()->assertInertia(fn ($page) => $page->where('customer.email', $email));
            $this->get('/account')->assertOk();
            $this->post('/account/logout');
        }
    }

    public function test_customers_and_admin_users_are_kept_apart(): void
    {
        $this->get('/account')->assertRedirect('/account/login');
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->actingAs($this->customer(), 'customer')->get('/account')->assertOk();
        auth()->shouldUse('web');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_an_admin_user_is_not_a_customer(): void
    {
        $this->actingAs($this->fullAccessUser())->get('/account')->assertRedirect('/account/login');
    }

    public function test_sign_in_attempts_are_limited(): void
    {
        foreach (range(1, 5) as $_) {
            $this->post('/account/login', ['email' => 'ada@example.com', 'password' => 'wrong']);
        }

        $this->post('/account/login', ['email' => 'ada@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_a_password_can_be_reset_but_not_for_an_admin_user_with_the_same_email(): void
    {
        Notification::fake();
        $customer = $this->customer();
        $user = $this->fullAccessUser();
        $user->update(['email' => $customer->email]);

        $unknown = $this->post('/account/forgot-password', ['email' => 'nobody@example.com'])->getSession()->get('status');
        $known = $this->post('/account/forgot-password', ['email' => $customer->email])->getSession()->get('status');
        $this->assertSame($unknown, $known);

        Notification::assertSentTo($customer, ResetCustomerPassword::class, function (ResetCustomerPassword $mail) use ($customer, &$token): bool {
            $token = $mail->token;

            return str_contains($mail->toMail($customer)->actionUrl, "/account/reset-password/{$token}");
        });

        $input = ['token' => $token, 'email' => $customer->email, 'password' => 'another-horse-2', 'password_confirmation' => 'another-horse-2'];
        $this->post('/admin/reset-password', $input);
        $this->assertFalse(Hash::check('another-horse-2', $user->fresh()->password));

        $this->post('/account/reset-password', [...$input, 'token' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/account/reset-password', $input)->assertRedirect('/account/login');
        $this->assertTrue(Hash::check('another-horse-2', $customer->fresh()->password));
    }

    public function test_changing_email_or_password_needs_the_current_password(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer, 'customer');

        $this->put('/account', ['name' => 'Ada L', 'email' => $customer->email])->assertSessionHasNoErrors();
        $this->put('/account', ['name' => 'Ada L', 'email' => 'new@example.com'])->assertSessionHasErrors('current_password');
        $this->put('/account', ['name' => 'Ada L', 'email' => 'new@example.com', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put('/account', ['name' => 'Ada L', 'email' => 'new@example.com', 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();

        $this->assertSame(['Ada L', 'new@example.com'], [$customer->fresh()->name, $customer->fresh()->email]);
        $this->assertTrue(Hash::check(self::PASSWORD, $customer->fresh()->password));
    }

    public function test_customers_reach_only_their_own_addresses(): void
    {
        $this->actingAs($this->customer(), 'customer');
        $this->post('/account/addresses', $this->address(['country' => 'EU']))->assertSessionHasErrors('country');
        $this->post('/account/addresses', $this->address())->assertRedirect('/account');
        $id = auth('customer')->user()->addresses()->value('id');
        $this->get('/account')->assertInertia(fn ($page) => $page->has('addresses', 1)->where('addresses.0.countryName', 'United Kingdom'));
        $this->get("/account/addresses/{$id}/edit")->assertInertia(fn ($page) => $page->where('address.line1', '1 High St'));

        $this->flushSession()->actingAs($this->customer('eve@example.com'), 'customer');
        $this->get("/account/addresses/{$id}/edit")->assertNotFound();
        $this->put("/account/addresses/{$id}", $this->address(['city' => 'Paris']))->assertNotFound();
        $this->delete("/account/addresses/{$id}")->assertNotFound();
        $this->assertDatabaseHas('customer_addresses', ['id' => $id, 'city' => 'London']);
    }

    public function test_the_customer_list_needs_its_permission(): void
    {
        $this->customer();

        $this->actingAs($this->userWith())->get('/admin/customers')->assertForbidden();
        $this->actingAs($this->userWith(CustomerPermission::ViewCustomers))->get('/admin/customers?search=ADA')
            ->assertInertia(fn ($page) => $page->has('customers.data', 1)->missing('customers.data.0.password'));
    }
}
