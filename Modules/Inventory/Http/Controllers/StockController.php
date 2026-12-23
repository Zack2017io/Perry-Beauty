<?php

namespace Modules\Inventory\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\Notify;
use Modules\Core\Services\StoreSettings;
use Modules\Inventory\Enums\StockReason;
use Modules\Inventory\Http\Requests\StockAdjustmentRequest;
use Modules\Inventory\Models\StockLocation;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Repositories\StockRepository;
use Modules\Inventory\Services\StockService;

class StockController
{
    public function __construct(private readonly StockRepository $stock) {}

    public function index(Request $request, StoreSettings $settings): Response
    {
        $search = $request->string('search')->trim()->toString();
        $lowOnly = $request->boolean('low');
        $variants = $this->stock->paginate($search, $lowOnly);
        $onHand = $this->stock->onHandByLocation($variants->pluck('id')->all());

        return Inertia::render('admin/stock/Index', [
            'filters' => ['search' => $search, 'low' => $lowOnly],
            'lowStockThreshold' => $settings->get('low_stock_threshold'),
            'locations' => $this->locations(),
            'variants' => $variants->through(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'product' => $variant->product->name,
                'title' => $variant->title,
                'sku' => $variant->sku,
                'total' => (int) $variant->total_on_hand,
                'onHand' => (object) ($onHand[$variant->id] ?? collect())->all(),
            ]),
        ]);
    }

    public function show(ProductVariant $variant): Response
    {
        return Inertia::render('admin/stock/Show', [
            'variant' => [...$variant->only(['id', 'title', 'sku']), 'product' => $variant->product->name],
            'locations' => $this->locations(),
            'onHand' => (object) $this->stock->onHandByLocation([$variant->id])->get($variant->id, collect())->all(),
            'reasons' => array_map(fn (StockReason $reason): array => ['value' => $reason->value, 'label' => $reason->label()], StockReason::manual()),
            'movements' => StockMovement::query()->where('product_variant_id', $variant->id)->with('user:id,name', 'location')
                ->latest('id')->simplePaginate(25)
                ->through(fn (StockMovement $movement): array => [
                    'id' => $movement->id,
                    'createdAt' => $movement->created_at->toIso8601String(),
                    'user' => $movement->user?->name,
                    'location' => $movement->location->name,
                    'reason' => $movement->reason,
                    'change' => $movement->change,
                    'onHandAfter' => $movement->on_hand_after,
                    'note' => $movement->note,
                ]),
        ]);
    }

    public function update(StockAdjustmentRequest $request, ProductVariant $variant, StockService $stockService): RedirectResponse
    {
        $stockService->adjust($variant, $request->location(), $request->reason(), $request->integer('quantity'), $request->validated('note'));
        Notify::success("Stock updated for {$variant->sku}.");

        return to_route('admin.stock.show', $variant);
    }

    /** @return list<array{id: int, name: string}> */
    private function locations(): array
    {
        return StockLocation::query()->orderBy('name')->get(['id', 'name'])->toArray();
    }
}
