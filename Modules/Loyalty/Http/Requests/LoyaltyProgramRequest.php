<?php

namespace Modules\Loyalty\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoyaltyProgramRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_on' => ['required', 'boolean'],
            'points_per_unit' => ['required', 'decimal:0,2', 'gt:0', 'max:10000'],
            'rewards' => ['present', 'array', 'max:20', 'required_if_accepted:is_on'],
            'rewards.*' => ['array:points,amount'],
            'rewards.*.points' => ['required', 'integer', 'min:1', 'max:10000000', 'distinct'],
            'rewards.*.amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'points_per_unit' => 'Enter a number such as 1 or 0.5.',
            'rewards.required_if_accepted' => 'Add at least one reward before switching this on.',
            'rewards.*.points.distinct' => 'Another reward costs the same.',
            'rewards.*.points' => 'Enter a whole number such as 100.',
            'rewards.*.amount' => 'Enter an amount such as 5.',
        ];
    }

    /** @return array{is_on: bool, points_per_unit: string, rewards: list<array{points: int, amount: string}>} */
    public function program(): array
    {
        return [
            'is_on' => $this->boolean('is_on'),
            'points_per_unit' => (string) $this->validated('points_per_unit'),
            'rewards' => collect($this->validated('rewards'))->sortBy('points')
                ->map(fn (array $reward): array => ['points' => (int) $reward['points'], 'amount' => (string) $reward['amount']])->values()->all(),
        ];
    }
}
