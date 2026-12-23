<?php

namespace Modules\Customers\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Support\Like;
use Modules\Customers\Models\Customer;

class CustomerController
{
    public function __invoke(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/Customers', [
            'search' => $search,
            'customers' => Customer::query()
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'ilike', Like::contains($search)))
                ->latest('id')->paginate(50, ['id', 'name', 'email', 'created_at'])->withQueryString(),
        ]);
    }
}
