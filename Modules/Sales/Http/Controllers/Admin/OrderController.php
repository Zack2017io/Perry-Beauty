<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Core\Support\Like;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Http\Requests\OrderStatusRequest;
use Modules\Sales\Models\Order;
use Modules\Sales\Services\OrderPresenter;
use Modules\Sales\Services\OrderService;

class OrderController
{
    public function __construct(private readonly OrderPresenter $presenter) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->enum('status', OrderStatus::class);

        return Inertia::render('admin/orders/Index', [
            'filters' => ['search' => $search, 'status' => $status],
            'orders' => Order::query()
                ->when($search !== '', fn ($query) => $query->whereAny(['id', 'email'], 'ilike', Like::contains($search)))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')->paginate(50)->withQueryString()
                ->through($this->presenter->summary(...)),
        ]);
    }

    public function show(Order $order): Response
    {
        return Inertia::render('admin/orders/Show', [
            'order' => $this->presenter->details($order),
            'nextStatuses' => $order->status->next(),
        ]);
    }

    public function update(OrderStatusRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        $orders->changeStatus($order, $request->status(), $request->tracking());
        Notify::success("Order {$order->id} is now {$order->status->value}.");

        return to_route('admin.orders.show', $order);
    }
}
