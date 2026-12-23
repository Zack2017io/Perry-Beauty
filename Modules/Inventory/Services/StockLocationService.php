<?php

namespace Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Inventory\Models\StockLocation;

class StockLocationService
{
    public function save(StockLocation $location, string $name): void
    {
        DB::transaction(function () use ($location, $name): void {
            $before = $location->exists ? $location->only('name') : null;
            $location->fill(['name' => $name])->save();

            AuditEvent::record($before ? 'stock_location.updated' : 'stock_location.created', $location, array_filter([
                'before' => $before,
                'after' => $location->only('name'),
            ]));
        });
    }

    public function delete(StockLocation $location): void
    {
        DB::transaction(function () use ($location): void {
            $location->delete();

            AuditEvent::record('stock_location.deleted', $location, ['before' => $location->only('name')]);
        });
    }
}
