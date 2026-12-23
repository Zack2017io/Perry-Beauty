<?php

namespace Modules\Inventory\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Inventory\Http\Requests\StockLocationRequest;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Services\StockLocationService;

class StockLocationController
{
    public function __construct(private readonly StockLocationService $locationService) {}

    public function index(): Response
    {
        return Inertia::render('admin/stock/Locations', [
            'locations' => StockLocation::query()->withExists('movements')->orderBy('name')->get()->map(fn (StockLocation $location): array => [
                ...$location->only(['id', 'name']),
                'isUsed' => $location->movements_exists,
            ]),
        ]);
    }

    public function store(StockLocationRequest $request): RedirectResponse
    {
        return $this->save(new StockLocation, $request);
    }

    public function update(StockLocationRequest $request, StockLocation $location): RedirectResponse
    {
        return $this->save($location, $request);
    }

    public function destroy(StockLocation $location): RedirectResponse
    {
        if ($location->movements()->exists()) {
            Notify::error('This location has stock history, so it cannot be deleted.');
        } else {
            $this->locationService->delete($location);
            Notify::success("{$location->name} was deleted.");
        }

        return to_route('admin.stock.locations.index');
    }

    private function save(StockLocation $location, StockLocationRequest $request): RedirectResponse
    {
        $this->locationService->save($location, $request->validated('name'));
        Notify::success("{$location->name} was saved.");

        return to_route('admin.stock.locations.index');
    }
}
