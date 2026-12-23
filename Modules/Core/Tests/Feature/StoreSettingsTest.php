<?php

namespace Modules\Core\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\ExchangeRates;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Tests\CreatesUsers;
use Tests\TestCase;

class StoreSettingsTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->actingAs($this->fullAccessUser());
    }

    /** @return array<string, mixed> */
    private function input(array $overrides = []): array
    {
        return [
            'name' => 'Another Store',
            'tagline' => config('store.tagline'),
            'announcement' => 'Hello',
            'support_email' => 'help@example.com',
            'colors' => [...config('store.colors'), 'primary' => '#112233'],
            'currencies' => 'usd, tzs',
            'default_currency' => 'TZS',
            'low_stock_threshold' => 3,
            // As text, the way forms send them.
            'minutes_to_pay' => '45',
            'bag_days' => '30',
            'gift_card_months' => '',
            'disabled_modules' => ['inventory'],
            ...$overrides,
        ];
    }

    public function test_a_store_can_be_rebranded(): void
    {
        $this->put('/admin/settings', $this->input(['logo' => UploadedFile::fake()->image('logo.png')]))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/settings');

        app()->forgetScopedInstances();
        $settings = app(StoreSettings::class);
        $this->assertSame('Another Store', $settings->get('name'));
        $this->assertSame(['USD', 'TZS'], $settings->get('currencies'));
        $this->assertSame([45, 30, null], [$settings->get('minutes_to_pay'), $settings->get('bag_days'), $settings->get('gift_card_months')]);
        Storage::disk('public')->assertExists($settings->get('logo_path'));

        $this->get('/admin/settings')->assertSee('--brand-primary: #112233', false);

        // The tagline did not change, so it is not in the log.
        $this->assertArrayNotHasKey('tagline', AuditEvent::query()->where('event', 'settings.updated')->sole()->changes['after']);
    }

    public function test_replacing_the_logo_deletes_the_old_file(): void
    {
        $this->put('/admin/settings', $this->input(['logo' => UploadedFile::fake()->image('a.png')]));
        $old = app(StoreSettings::class)->get('logo_path');
        $this->put('/admin/settings', $this->input(['logo' => UploadedFile::fake()->image('b.png')]));

        Storage::disk('public')->assertMissing($old);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->put('/admin/settings', $this->input([
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            'colors' => [...config('store.colors'), 'primary' => 'red;}body{display:none'],
            'currencies' => 'USD, DOLLARS',
            'default_currency' => 'EUR',
            'disabled_modules' => ['core'],
        ]))->assertSessionHasErrors(['disabled_modules.0', 'logo', 'colors.primary', 'currencies.1', 'default_currency']);

        $this->assertDatabaseEmpty('settings');
    }

    public function test_exchange_rates_are_kept_only_for_the_other_store_currencies(): void
    {
        $this->put('/admin/settings', $this->input([
            'currencies' => 'USD, CAD, GBP',
            'default_currency' => 'USD',
            'exchange_rates' => ['CAD' => '1.37', 'GBP' => '', 'USD' => '2', 'EUR' => '0.9'],
        ]))->assertSessionHasNoErrors();
        app()->forgetScopedInstances();
        $this->assertSame(['CAD' => 1.37], app(StoreSettings::class)->exchangeRates());

        $this->put('/admin/settings', $this->input([
            'currencies' => 'USD, CAD, GBP, JPY',
            'default_currency' => 'USD',
            'exchange_rates' => ['CAD' => '0', 'GBP' => 'lots', 'JPY' => '150'],
        ]))->assertSessionHasErrors(['exchange_rates.CAD', 'exchange_rates.GBP', 'exchange_rates.JPY']);
    }

    public function test_automatic_rates_are_fetched_and_typed_ones_are_left_alone(): void
    {
        $cad = 1.4358;
        $isDown = false;
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use (&$cad, &$isDown) {
            $this->assertSame('USD', $request['base']);

            return $isDown ? Http::response([], 503) : Http::response([
                ['base' => 'USD', 'quote' => 'CAD', 'rate' => $cad],
                ['base' => 'USD', 'quote' => 'GBP', 'rate' => 0.78188],
                ['base' => 'USD', 'quote' => 'AUD', 'rate' => 0],
            ]);
        });
        $rates = function (): array {
            app()->forgetScopedInstances();

            return app(StoreSettings::class)->exchangeRates();
        };
        $input = ['currencies' => 'USD, CAD, GBP, AUD', 'default_currency' => 'USD', 'exchange_rates' => ['GBP' => '0.8']];

        $this->put('/admin/settings', $this->input([...$input, 'automatic_rates' => ['CAD']]))->assertSessionHasNoErrors();
        $this->assertEquals(['CAD' => 1.4358, 'GBP' => 0.8], $rates());

        $cad = 1.5;
        $this->artisan('schedule:test', ['--name' => 'refresh-exchange-rates'])->assertSuccessful();
        $this->assertEquals(['CAD' => 1.5, 'GBP' => 0.8], $rates());

        // Without an answer the last rates stay.
        $isDown = true;
        $this->assertSame(['CAD'], app(ExchangeRates::class)->refresh());
        $this->assertEquals(['CAD' => 1.5, 'GBP' => 0.8], $rates());

        // A rate of nothing would make everything free.
        $isDown = false;
        $this->put('/admin/settings', $this->input([...$input, 'automatic_rates' => ['AUD', 'USD', 'EUR']]))->assertSessionHasNoErrors();
        $this->assertSame(['AUD'], app(StoreSettings::class)->get('automatic_rates'));
        $this->assertEquals(['GBP' => 0.8], $rates());

        $this->put('/admin/settings', $this->input(['currencies' => 'USD, JPY', 'default_currency' => 'USD', 'automatic_rates' => ['JPY']]))->assertSessionHasErrors('automatic_rates.0');
    }
}
