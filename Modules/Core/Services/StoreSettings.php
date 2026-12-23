<?php

namespace Modules\Core\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Setting;

/**
 * Store settings saved in the admin, on top of the defaults in config/store.php.
 */
class StoreSettings
{
    /** @var array<string, mixed>|null */
    private ?array $settings = null;

    public function __construct(private readonly PublicFiles $files) {}

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->settings ??= array_replace(
            config('store'),
            Setting::query()->whereIn('key', array_keys(config('store')))->get()->pluck('value', 'key')->all(),
        );
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key];
    }

    /** @return array<string, float> The currencies shoppers can choose besides the default one, by code. */
    public function exchangeRates(): array
    {
        $codes = array_diff($this->get('currencies'), [$this->get('default_currency')]);

        return array_map(floatval(...), Arr::only($this->get('exchange_rates'), $codes));
    }

    public function logoUrl(): ?string
    {
        return $this->files->url($this->get('logo_path'));
    }

    /** @param  array<string, mixed>  $values */
    public function update(array $values, ?UploadedFile $logo = null): void
    {
        $before = $this->all();

        if ($logo) {
            $values['logo_path'] = $this->files->store($logo, 'branding');
        }

        $this->save($this->changedValues($values, $before), $before);

        if ($logo) {
            $this->files->delete($before['logo_path']);
        }

        $this->settings = null;
    }

    /**
     * Compares loosely so key order inside colors, which jsonb does not keep, is not seen as a change.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $before
     * @return array<string, mixed>
     */
    private function changedValues(array $values, array $before): array
    {
        return array_filter($values, fn (mixed $value, string $key): bool => $value != $before[$key], ARRAY_FILTER_USE_BOTH);
    }

    /**
     * @param  array<string, mixed>  $changed
     * @param  array<string, mixed>  $before
     */
    private function save(array $changed, array $before): void
    {
        if ($changed === []) {
            return;
        }

        DB::transaction(function () use ($changed, $before): void {
            foreach ($changed as $key => $value) {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }

            AuditEvent::record('settings.updated', changes: [
                'before' => array_intersect_key($before, $changed),
                'after' => $changed,
            ]);
        });
    }
}
