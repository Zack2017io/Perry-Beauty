<?php

namespace Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Catalog\Models\ProductVariant;
use Modules\Inventory\Enums\StockReason;
use Modules\Inventory\Models\StockLevel;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Models\StockMovement;

class StockService
{
    public function adjust(ProductVariant $variant, StockLocation $location, StockReason $reason, int $quantity, ?string $note = null): void
    {
        DB::transaction(function () use ($variant, $location, $reason, $quantity, $note): void {
            $level = $this->lockLevel($variant, $location);
            $change = $reason->change($quantity, $level->on_hand);

            if ($level->on_hand + $change < 0) {
                throw ValidationException::withMessages(['quantity' => "Only {$level->on_hand} in stock at {$location->name}."]);
            }

            $level->increment('on_hand', $change);

            StockMovement::query()->create([
                'product_variant_id' => $variant->id,
                'stock_location_id' => $location->id,
                'user_id' => auth('web')->id(),
                'reason' => $reason,
                'change' => $change,
                'on_hand_after' => $level->on_hand,
                'note' => $note,
            ]);
        });
    }

    /** Holds the row until the transaction ends, so two people cannot change the same number at once. */
    private function lockLevel(ProductVariant $variant, StockLocation $location): StockLevel
    {
        $key = ['product_variant_id' => $variant->id, 'stock_location_id' => $location->id];

        StockLevel::query()->insertOrIgnore([...$key, 'created_at' => now(), 'updated_at' => now()]);

        return StockLevel::query()->where($key)->lockForUpdate()->sole();
    }
}
