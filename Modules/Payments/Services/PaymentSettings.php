<?php

namespace Modules\Payments\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Setting;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Support\Money;

/**
 * The store's own Stripe key and whether checkout is open, both set in the admin. The key is
 * encrypted and never leaves the server.
 */
class PaymentSettings
{
    private const KEY = 'payments';

    public function __construct(private readonly StoreSettings $store) {}

    public function isOpen(): bool
    {
        return $this->isOn() && $this->problem() === null;
    }

    public function isOn(): bool
    {
        return $this->values()['is_on'];
    }

    /** Whether Stripe Tax adds sales tax on the payment page. */
    public function collectsTax(): bool
    {
        return $this->values()['collects_tax'];
    }

    /** Why payments cannot be taken, or null when they can. */
    public function problem(): ?string
    {
        $key = $this->secretKey();

        return match (true) {
            $key === null => 'Add your Stripe key to take payments.',
            app()->isProduction() && ! $this->isLive($key) => 'This is a test key, so nobody would really pay. Add your live key.',
            ! Money::hasCents($this->store->get('default_currency')) => 'Payments work only in currencies with cents, such as USD.',
            default => null,
        };
    }

    public function secretKey(): ?string
    {
        $encrypted = $this->values()['secret_key'];

        // A key that cannot be read, after APP_KEY changed, closes checkout instead of breaking the shop.
        return $encrypted ? rescue(fn (): string => Crypt::decryptString($encrypted)) : null;
    }

    /** Enough to recognise the key, not to use it. */
    public function keyHint(): ?string
    {
        $key = $this->secretKey();

        return $key ? substr($key, 0, 8).'…'.substr($key, -4) : null;
    }

    public function save(bool $isOn, ?string $newKey, bool $collectsTax = false): void
    {
        DB::transaction(function () use ($isOn, $newKey, $collectsTax): void {
            $before = ['is_on' => $this->isOn(), 'collects_tax' => $this->collectsTax(), 'key' => $this->keyHint()];

            Setting::query()->updateOrCreate(['key' => self::KEY], ['value' => [
                'is_on' => $isOn,
                'collects_tax' => $collectsTax,
                'secret_key' => $newKey ? Crypt::encryptString($newKey) : $this->values()['secret_key'],
            ]]);

            AuditEvent::record('payments.updated', changes: [
                'before' => $before,
                'after' => ['is_on' => $isOn, 'collects_tax' => $collectsTax, 'key' => $this->keyHint()],
            ]);
        });
    }

    /** @return array{is_on: bool, collects_tax: bool, secret_key: ?string} */
    private function values(): array
    {
        return ['is_on' => false, 'collects_tax' => false, 'secret_key' => null, ...Setting::query()->find(self::KEY)->value ?? []];
    }

    private function isLive(string $key): bool
    {
        return str_contains($key, '_live_');
    }
}
