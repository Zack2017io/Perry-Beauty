<?php

namespace Modules\Groups\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Models\Product;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Core\Services\Notify;
use Modules\Groups\Http\Requests\GroupProductRequest;
use Modules\Groups\Http\Requests\GroupRequest;
use Modules\Groups\Models\CustomerGroup;
use Modules\Groups\Services\Groups;

class GroupController
{
    public function __construct(private readonly Groups $groups) {}

    public function index(): Response
    {
        return Inertia::render('admin/groups/Index', [
            'groups' => CustomerGroup::query()->orderBy('name')
                ->withCount(['members' => fn ($members) => $members->where('status', ApplicationStatus::Approved)])
                ->get(['id', 'name', 'slug', 'is_open']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/groups/Form', ['group' => null, 'products' => [], 'canDelete' => false]);
    }

    public function store(GroupRequest $request): RedirectResponse
    {
        $this->groups->save($group = new CustomerGroup, $request->values());
        Notify::success("{$group->name} was added.");

        return to_route('admin.groups.edit', $group);
    }

    public function edit(CustomerGroup $group): Response
    {
        $ownRules = $group->products()->pluck('product_id');

        return Inertia::render('admin/groups/Form', [
            'group' => $group->only(['id', 'slug', ...$group->getFillable()]),
            'products' => Product::query()->where('is_gift_card', false)->orderBy('name')->get(['id', 'name'])
                ->map(fn (Product $product): array => [...$product->only(['id', 'name']), 'hasOwnRules' => $ownRules->contains($product->id)]),
            'canDelete' => $group->members()->doesntExist(),
        ]);
    }

    public function update(GroupRequest $request, CustomerGroup $group): RedirectResponse
    {
        $this->groups->save($group, $request->values());
        Notify::success("{$group->name} was saved.");

        return to_route('admin.groups.edit', $group);
    }

    public function destroy(CustomerGroup $group): RedirectResponse
    {
        abort_if($group->members()->exists(), 409);
        $this->groups->delete($group);
        Notify::success("{$group->name} was deleted.");

        return to_route('admin.groups.index');
    }

    public function editProduct(CustomerGroup $group, Product $product): Response
    {
        return Inertia::render('admin/groups/Product', [
            'group' => $group->only(['id', 'name']),
            'product' => [...$product->only(['id', 'name']), 'variants' => $product->variants->map->only(['id', 'title', 'price'])],
            'rule' => $group->products()->where('product_id', $product->id)->first()?->only(['tiers', 'minimum_quantity', 'prices']),
        ]);
    }

    public function updateProduct(GroupProductRequest $request, CustomerGroup $group, Product $product): RedirectResponse
    {
        $this->groups->saveProduct($group, $product->id, $request->values());
        Notify::success("{$product->name} was saved for {$group->name}.");

        return to_route('admin.groups.edit', $group);
    }
}
