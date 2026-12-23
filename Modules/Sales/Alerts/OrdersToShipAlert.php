<?php

namespace Modules\Sales\Alerts;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Core\Contracts\AdminAlert;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Enums\SalesPermission;
use Modules\Sales\Models\Order;

class OrdersToShipAlert implements AdminAlert
{
    public function for(User $user): ?array
    {
        if (! $user->can(SalesPermission::ViewOrders) || ! $count = Order::query()->where('status', OrderStatus::Placed)->count()) {
            return null;
        }

        return [
            'message' => $count.' '.Str::plural('order', $count).' to ship',
            'href' => route('admin.orders.index', ['status' => OrderStatus::Placed->value], false),
        ];
    }
}
