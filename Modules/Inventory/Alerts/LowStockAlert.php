<?php

namespace Modules\Inventory\Alerts;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Core\Contracts\AdminAlert;
use Modules\Inventory\Enums\InventoryPermission;
use Modules\Inventory\Repositories\StockRepository;

class LowStockAlert implements AdminAlert
{
    public function __construct(private readonly StockRepository $stock) {}

    public function for(User $user): ?array
    {
        if (! $user->can(InventoryPermission::ViewStock) || ! $count = $this->stock->countLow()) {
            return null;
        }

        return [
            'message' => $count.' '.Str::plural('variant', $count).' on sale '.($count === 1 ? 'is' : 'are').' low on stock',
            'href' => route('admin.stock.index', ['low' => 1], false),
        ];
    }
}
