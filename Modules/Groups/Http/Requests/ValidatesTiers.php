<?php

namespace Modules\Groups\Http\Requests;

/** The quantity steps of a group, and of one product in it. */
trait ValidatesTiers
{
    /** @return array<string, mixed> */
    private function tierRules(): array
    {
        return [
            'tiers' => ['present', 'array', 'max:10'],
            'tiers.*' => ['array:quantity,percentage'],
            'tiers.*.quantity' => ['required', 'integer', 'min:1', 'max:100000', 'distinct'],
            'tiers.*.percentage' => ['required', 'decimal:0,2', 'min:0', 'max:100'],
            'minimum_quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /** @return array<string, string> */
    private function tierMessages(): array
    {
        return [
            'tiers.*.quantity.distinct' => 'Another step starts at the same number.',
            'tiers.*.quantity' => 'Enter a whole number such as 10.',
            'tiers.*.percentage' => 'Enter a percentage from 0 to 100.',
        ];
    }

    /** @return list<array{quantity: int, percentage: string}> From the smallest quantity up, which GroupTerms counts on. */
    private function tiers(): array
    {
        return collect($this->validated('tiers'))
            ->map(fn (array $tier): array => ['quantity' => (int) $tier['quantity'], 'percentage' => (string) $tier['percentage']])
            ->sortBy('quantity')->values()->all();
    }

    private function minimumQuantity(): ?int
    {
        return $this->filled('minimum_quantity') ? $this->integer('minimum_quantity') : null;
    }
}
