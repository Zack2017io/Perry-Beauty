<?php

namespace Modules\Ambassadors\Services;

use Modules\Core\Services\StoreSettings;

/**
 * The rules of the program, set in the admin.
 */
class AmbassadorProgram
{
    private const KEY = 'ambassadors';

    public function __construct(private readonly StoreSettings $settings) {}

    public function isOn(): bool
    {
        return $this->rules()['is_on'];
    }

    /** @return array{is_on: bool, intro: ?string, commission_percentage: ?string, discount_percentage: ?string, link_days: int, days_to_wait: int, minimum_payout: string} */
    public function rules(): array
    {
        return $this->settings->get(self::KEY);
    }

    public function daysToWait(): int
    {
        return $this->rules()['days_to_wait'];
    }

    /** Commission is kept and paid in the store's own currency. */
    public function currency(): string
    {
        return $this->settings->get('default_currency');
    }

    /** @param  array<string, mixed>  $rules */
    public function update(array $rules): void
    {
        $this->settings->update([self::KEY => $rules]);
    }
}
