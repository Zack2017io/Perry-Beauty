<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Models\Product;
use Modules\Core\Services\Notify;
use Modules\Sales\Http\Requests\DiscountRequest;
use Modules\Sales\Models\Discount;
use Modules\Sales\Services\DiscountService;

class DiscountController
{
    public function __construct(private readonly DiscountService $discounts) {}

    public function index(): Response
    {
        return Inertia::render('admin/discounts/Index', [
            'discounts' => Discount::query()->whereNull('customer_id')->withCount('orders')->latest('id')->paginate(50)
                ->through(fn (Discount $discount): array => $discount->only([
                    'id', 'name', 'code', 'kind', 'value', 'usage_limit', 'is_active', 'starts_at', 'ends_at', 'orders_count',
                ])),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(DiscountRequest $request): RedirectResponse
    {
        return $this->save(new Discount, $request);
    }

    public function edit(Discount $discount): Response
    {
        return $this->form($discount);
    }

    public function update(DiscountRequest $request, Discount $discount): RedirectResponse
    {
        return $this->save($discount, $request);
    }

    public function destroy(Discount $discount): RedirectResponse
    {
        $this->discounts->delete($discount);
        Notify::success("{$discount->name} was deleted.");

        return to_route('admin.discounts.index');
    }

    private function form(?Discount $discount): Response
    {
        return Inertia::render('admin/discounts/Form', [
            'discount' => $discount?->only(['id', ...$discount->getFillable()]),
            'products' => Product::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'collections' => Collection::query()->orderBy('name')->get(['id', 'name'])->toArray(),
        ]);
    }

    private function save(Discount $discount, DiscountRequest $request): RedirectResponse
    {
        $this->discounts->save($discount, $request->validated());
        Notify::success("{$discount->name} was saved.");

        return to_route('admin.discounts.index');
    }
}
