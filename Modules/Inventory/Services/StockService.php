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

            $this->change($level, $reason, $change, $note, auth('web')->id());
        });
    }

    /**
     * Takes sold items from the locations that have most, or fails without taking any.
     * Call it inside a transaction, with variants in id order so two orders cannot block each other.
     *
     * @return list<array{location_id: int, quantity: int}> Where they came from, for putBack().
     */
    public function take(int $variantId, int $quantity, string $note): array
    {
        $levels = StockLevel::query()->where('product_variant_id', $variantId)->orderBy('id')->lockForUpdate()->get();

        if ($levels->sum('on_hand') < $quantity) {
            throw ValidationException::withMessages(['bag' => 'Something in your bag has just sold out. Please check your bag.']);
        }

        $taken = [];

        foreach ($levels->where('on_hand', '>', 0)->sortByDesc('on_hand') as $level) {
            $part = min($quantity, $level->on_hand);

            if ($part === 0) {
                break;
            }

            $this->change($level, StockReason::Sold, -$part, $note);
            $taken[] = ['location_id' => $level->stock_location_id, 'quantity' => $part];
            $quantity -= $part;
        }

        return $taken;
    }

    /** @param  list<array{location_id: int, quantity: int}>  $taken */
    public function putBack(int $variantId, array $taken, string $note): void
    {
        foreach ($taken as ['location_id' => $locationId, 'quantity' => $quantity]) {
            $level = StockLevel::query()->where(['product_variant_id' => $variantId, 'stock_location_id' => $locationId])->lockForUpdate()->sole();

            $this->change($level, StockReason::Cancelled, $quantity, $note, auth('web')->id());
        }
    }

    private function change(StockLevel $level, StockReason $reason, int $change, ?string $note, ?int $userId = null): void
    {
        $level->increment('on_hand', $change);

        StockMovement::query()->create([
            'product_variant_id' => $level->product_variant_id,
            'stock_location_id' => $level->stock_location_id,
            'user_id' => $userId,
            'reason' => $reason,
            'change' => $change,
            'on_hand_after' => $level->on_hand,
            'note' => $note,
        ]);
    }

    /** Holds the row until the transaction ends, so two people cannot change the same number at once. */
    private function lockLevel(ProductVariant $variant, StockLocation $location): StockLevel
    {
        $key = ['product_variant_id' => $variant->id, 'stock_location_id' => $location->id];

        StockLevel::query()->insertOrIgnore([...$key, 'created_at' => now(), 'updated_at' => now()]);

        return StockLevel::query()->where($key)->lockForUpdate()->sole();
    }
}
