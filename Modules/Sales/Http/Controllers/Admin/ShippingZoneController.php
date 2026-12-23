<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Support\Country;
use Modules\Sales\Http\Requests\ShippingZoneRequest;
use Modules\Sales\Models\ShippingRate;
use Modules\Sales\Models\ShippingZone;
use Modules\Sales\Services\ShippingService;

class ShippingZoneController
{
    public function __construct(
        private readonly StoreSettings $settings,
        private readonly ShippingService $shipping,
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/shipping/Index', [
            'zones' => ShippingZone::query()->with('rates')->orderBy('name')->get()->map(fn (ShippingZone $zone): array => [
                ...$zone->only(['id', 'name']),
                'countries' => array_map(Country::name(...), $zone->countries),
                'rates' => $zone->rates->pluck('name'),
            ]),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(ShippingZoneRequest $request): RedirectResponse
    {
        return $this->save(new ShippingZone, $request);
    }

    public function edit(ShippingZone $zone): Response
    {
        return $this->form($zone);
    }

    public function update(ShippingZoneRequest $request, ShippingZone $zone): RedirectResponse
    {
        return $this->save($zone, $request);
    }

    public function destroy(ShippingZone $zone): RedirectResponse
    {
        $this->shipping->delete($zone);
        Notify::success("{$zone->name} was deleted.");

        return to_route('admin.shipping.index');
    }

    private function form(?ShippingZone $zone): Response
    {
        return Inertia::render('admin/shipping/Form', [
            'zone' => $zone ? [
                ...$zone->only(['id', 'name', 'countries']),
                'rates' => $zone->rates->map(fn (ShippingRate $rate): array => $rate->only(['name', 'price', 'free_from', 'delivery_estimate', 'prices', 'free_from_prices'])),
            ] : null,
            'exchangeRates' => $this->settings->exchangeRates(),
        ]);
    }

    private function save(ShippingZone $zone, ShippingZoneRequest $request): RedirectResponse
    {
        $this->shipping->save($zone, $request->validated('name'), array_values($request->validated('countries')), $request->rates());
        Notify::success("{$zone->name} was saved.");

        return to_route('admin.shipping.index');
    }
}
