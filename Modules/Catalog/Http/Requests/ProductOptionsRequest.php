<?php

namespace Modules\Catalog\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Catalog\DTOs\OptionData;
use Modules\Catalog\DTOs\OptionValueData;

class ProductOptionsRequest extends FormRequest
{
    private const MAX_VARIANTS = 500;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'options' => ['bail', 'present', 'array', 'max:3', $this->limitVariants(...)],
            'options.*.id' => ['nullable', 'integer', 'distinct'],
            'options.*.name' => ['required', 'string', 'max:50', 'not_regex:/:/', 'distinct:ignore_case'],
            'options.*.has_swatches' => ['required', 'boolean'],
            'options.*.values' => ['required', 'array', 'min:1', $this->rejectRepeatedNames(...)],
            'options.*.values.*.id' => ['nullable', 'integer', 'distinct'],
            'options.*.values.*.name' => ['required', 'string', 'max:100'],
            'options.*.values.*.code' => ['nullable', 'string', 'max:30'],
            'options.*.values.*.swatch' => ['nullable', 'hex_color', 'size:7'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'options.*.name.not_regex' => 'Leave out the colon.',
            'options.*.values.required' => 'Add at least one value.',
            'options.*.values.*.name.required' => 'Name every value.',
        ];
    }

    private function limitVariants(string $attribute, mixed $options, Closure $fail): void
    {
        $total = array_product(array_map(fn (mixed $option): int => count((array) ($option['values'] ?? [])), $options));

        if ($total > self::MAX_VARIANTS) {
            $fail("These options make {$total} variants. The limit is ".self::MAX_VARIANTS.'.');
        }
    }

    private function rejectRepeatedNames(string $attribute, mixed $values, Closure $fail): void
    {
        $names = array_map(fn (mixed $name): string => mb_strtolower(trim((string) $name)), array_filter(array_column((array) $values, 'name'), is_string(...)));

        if (count($names) !== count(array_unique($names))) {
            $fail('Two values have the same name.');
        }
    }

    /** @return list<OptionData> */
    public function toData(): array
    {
        return array_map(fn (array $option): OptionData => new OptionData(
            id: $option['id'] ?? null,
            name: $option['name'],
            hasSwatches: (bool) $option['has_swatches'],
            values: array_map(fn (array $value): OptionValueData => new OptionValueData(
                id: $value['id'] ?? null,
                name: $value['name'],
                code: $value['code'] ?? null,
                swatch: $value['swatch'] ?? null,
            ), array_values($option['values'])),
        ), array_values($this->validated('options')));
    }
}
