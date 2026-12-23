<?php

namespace Modules\Loyalty\Services;

use Modules\Core\Services\StoreSettings;

/**
 * The rules of the program, set in the admin.
 */
class LoyaltyProgram
{
    private const KEY = 'loyalty';

    public function __construct(private readonly StoreSettings $settings) {}

    public function isOn(): bool
    {
        return $this->settings->get(self::KEY)['is_on'];
    }

    /** Points for each unit of the store's own currency. */
    public function pointsPerUnit(): float
    {
        return (float) $this->settings->get(self::KEY)['points_per_unit'];
    }

    /** @return list<array{points: int, amount: string}> What points can be swapped for. */
    public function rewards(): array
    {
        return $this->settings->get(self::KEY)['rewards'];
    }

    /** @param  array{is_on: bool, points_per_unit: string, rewards: list<array{points: int, amount: string}>}  $rules */
    public function update(array $rules): void
    {
        $this->settings->update([self::KEY => $rules]);
    }
}
