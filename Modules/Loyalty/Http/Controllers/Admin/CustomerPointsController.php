<?php

namespace Modules\Loyalty\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Customers\Models\Customer;
use Modules\Loyalty\Models\PointEntry;
use Modules\Loyalty\Services\Points;

class CustomerPointsController
{
    public function __construct(private readonly Points $points) {}

    public function show(Customer $customer): Response
    {
        return Inertia::render('admin/loyalty/Customer', [
            'customer' => $customer->only(['id', 'name', 'email']),
            'balance' => $this->points->balance($customer),
            'entries' => PointEntry::query()->where('customer_id', $customer->id)->latest('id')->simplePaginate(50, ['id', 'points', 'reason', 'note', 'order_id', 'created_at']),
        ]);
    }

    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $values = $request->validate([
            'points' => ['required', 'integer', 'not_in:0', 'between:-1000000,1000000'],
            'note' => ['required', 'string', 'max:200'],
        ]);
        $this->points->adjust($customer, (int) $values['points'], $values['note'], $request->user());
        Notify::success('The points were changed.');

        return to_route('admin.loyalty.customer', $customer);
    }
}
