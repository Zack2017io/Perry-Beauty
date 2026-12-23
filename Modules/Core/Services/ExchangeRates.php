<?php

namespace Modules\Core\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * Keeps the rates of the currencies the store set to automatic up to date. The others stay as typed.
 */
class ExchangeRates
{
    public function __construct(private readonly StoreSettings $settings) {}

    /** @return list<string> Automatic currencies that got no new rate. They keep the last one. */
    public function refresh(): array
    {
        $codes = $this->settings->get('automatic_rates');

        if ($codes === []) {
            return [];
        }

        $rates = Arr::only(rescue($this->latest(...), []), $codes);

        if ($rates !== []) {
            $this->settings->update([
                'exchange_rates' => [...$this->settings->get('exchange_rates'), ...$rates],
                'rates_updated_at' => now()->toIso8601String(),
            ]);
        }

        return array_values(array_diff($codes, array_keys($rates)));
    }

    /** @return array<string, string> What one unit of the default currency costs, by code. */
    private function latest(): array
    {
        // Asks for every currency, because the service refuses the whole list over one it does not know.
        return Http::timeout(10)->retry(2, 500)
            ->get(config('services.exchange_rates.url'), ['base' => $this->settings->get('default_currency')])->throw()->collect()
            ->filter(fn (mixed $row): bool => is_array($row) && is_string($row['quote'] ?? null) && is_numeric($row['rate'] ?? null) && $row['rate'] > 0)
            ->mapWithKeys(fn (array $row): array => [$row['quote'] => rtrim(rtrim(sprintf('%.10F', $row['rate']), '0'), '.')])
            ->all();
    }
}
