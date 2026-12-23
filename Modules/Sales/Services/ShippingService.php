<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Support\Country;
use Modules\Core\Support\Money;
use Modules\Sales\Models\ShippingRate;
use Modules\Sales\Models\ShippingZone;
use Modules\Storefront\Services\ShopCurrency;

class ShippingService
{
    public function __construct(private readonly ShopCurrency $currency) {}

    /**
     * Where the store delivers, and what each way costs for this bag.
     *
     * @return list<array{code: string, name: string, rates: list<array<string, mixed>>}>
     */
    public function destinations(int $subtotalCents, bool $isFree): array
    {
        return ShippingZone::query()->with('rates')->get()
            ->flatMap(fn (ShippingZone $zone): array => array_map(fn (string $code): array => [
                'code' => $code,
                'name' => Country::name($code),
                'rates' => $zone->rates->map(fn (ShippingRate $rate): array => [
                    ...$rate->only(['id', 'name', 'delivery_estimate']),
                    'price' => Money::amount($isFree ? 0 : $this->cents($rate, $subtotalCents)),
                ])->all(),
            ], $zone->countries))
            ->filter(fn (array $country): bool => $country['rates'] !== [])
            ->sortBy('name')->values()->all();
    }

    /** What this delivery costs in the shopper's currency, for a subtotal in that currency after discounts. */
    public function cents(ShippingRate $rate, int $subtotalCents): int
    {
        $isFree = $rate->free_from !== null && $subtotalCents >= Money::cents($this->currency->convert($rate->free_from));

        return $isFree ? 0 : Money::cents($this->currency->convert($rate->price));
    }

    public function findRate(int $id, string $country): ?ShippingRate
    {
        $zone = ShippingZone::query()->whereJsonContains('countries', $country)->first();

        return $zone?->rates()->find($id);
    }

    /**
     * @param  list<string>  $countries
     * @param  list<array<string, mixed>>  $rates
     */
    public function save(ShippingZone $zone, string $name, array $countries, array $rates): void
    {
        DB::transaction(function () use ($zone, $name, $countries, $rates): void {
            $before = $zone->exists ? $this->snapshot($zone) : null;

            $zone->fill(['name' => $name, 'countries' => $countries])->save();
            // Orders keep their own copy of the rate, so replacing them all is safe.
            $zone->rates()->delete();
            $zone->rates()->createMany($rates);

            AuditEvent::record($before ? 'shipping_zone.updated' : 'shipping_zone.created', $zone, array_filter([
                'before' => $before,
                'after' => $this->snapshot($zone),
            ]));
        });
    }

    public function delete(ShippingZone $zone): void
    {
        DB::transaction(function () use ($zone): void {
            $before = $this->snapshot($zone);
            $zone->delete();

            AuditEvent::record('shipping_zone.deleted', $zone, ['before' => $before]);
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(ShippingZone $zone): array
    {
        return [
            ...$zone->only(['name', 'countries']),
            'rates' => $zone->rates()->get(['name', 'price', 'free_from', 'delivery_estimate'])->toArray(),
        ];
    }
}
