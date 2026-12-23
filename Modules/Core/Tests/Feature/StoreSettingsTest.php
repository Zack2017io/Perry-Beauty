<?php

namespace Modules\Core\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\AuditEvent;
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
}
