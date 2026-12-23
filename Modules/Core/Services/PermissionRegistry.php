<?php

namespace Modules\Core\Services;

use Illuminate\Support\Collection;

class PermissionRegistry
{
    /** @return Collection<int, \BackedEnum> */
    public function all(): Collection
    {
        return collect(config('permissions'))->flatMap(fn (string $enum): array => $enum::cases());
    }

    /** @return list<string> */
    public function values(): array
    {
        return $this->all()->pluck('value')->all();
    }

    /** @return array<string, list<array{value: string, label: string}>> */
    public function grouped(): array
    {
        return $this->all()
            ->map(fn ($permission): array => ['value' => $permission->value, 'label' => $permission->label()])
            ->groupBy(fn (array $permission): string => strstr($permission['value'], '::', true))
            ->toArray();
    }
}
