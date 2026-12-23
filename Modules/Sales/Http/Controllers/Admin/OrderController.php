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
use Modules\Sales\Http\Requests\RefundRequest;
use Modules\Sales\Models\Order;
use Modules\Sales\Services\OrderPresenter;
use Modules\Sales\Services\OrderRefunds;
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
            'customerGroup' => $order->customer_group,
            'exchange' => $order->only(['base_currency', 'exchange_rate']),
            'nextStatuses' => $order->status->next(),
        ]);
    }

    public function update(OrderStatusRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        $orders->changeStatus($order, $request->status(), $request->tracking());
        Notify::success("Order {$order->id} is now {$order->status->value}.");

        return to_route('admin.orders.show', $order);
    }

    public function refund(RefundRequest $request, Order $order, OrderRefunds $refunds): RedirectResponse
    {
        abort_unless($order->isPaid(), 404);
        $refunds->refund($order, $request->cents());
        Notify::success('The refund was sent.');

        return to_route('admin.orders.show', $order);
    }
}
