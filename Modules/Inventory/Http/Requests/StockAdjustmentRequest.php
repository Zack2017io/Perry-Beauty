<?php

namespace Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Inventory\Enums\StockReason;
use Modules\Inventory\Models\StockLocation;

class StockAdjustmentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stock_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'reason' => ['required', Rule::enum(StockReason::class)->only(StockReason::manual())],
            // Counting zero is a real answer; receiving zero is not.
            'quantity' => ['required', 'integer', $this->reason() === StockReason::Counted ? 'min:0' : 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function location(): StockLocation
    {
        return StockLocation::query()->findOrFail($this->validated('stock_location_id'));
    }

    public function reason(): ?StockReason
    {
        return $this->enum('reason', StockReason::class);
    }
}
