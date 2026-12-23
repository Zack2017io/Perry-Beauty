<?php

namespace Modules\Storefront\DTOs;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Storefront\Enums\ProductSort;

/**
 * What a shopper asked for in the address bar. Anything that makes no sense is ignored, never an error.
 */
final readonly class ProductFilters
{
    private const MAX_OPTIONS = 50;

    /** @param  list<string>  $options  Each is "option name:value name". */
    public function __construct(
        public string $search = '',
        public array $options = [],
        public ?float $minPrice = null,
        public ?float $maxPrice = null,
        public bool $inStock = false,
        public ProductSort $sort = ProductSort::Newest,
        public ?int $collectionId = null,
    ) {}

    public static function fromRequest(Request $request, ?int $collectionId = null): self
    {
        return new self(
            search: self::text($request->query('search')),
            options: self::options($request->query('options')),
            minPrice: self::price($request->query('min_price')),
            maxPrice: self::price($request->query('max_price')),
            inStock: $request->query('in_stock') === '1',
            sort: ProductSort::tryFrom(self::text($request->query('sort'))) ?? ProductSort::Newest,
            collectionId: $collectionId,
        );
    }

    /** @return array<string, list<string>> Chosen value names by option name. */
    public function valuesByOption(): array
    {
        $values = [];

        foreach ($this->options as $option) {
            [$name, $value] = explode(':', $option, 2);
            $values[$name][] = $value;
        }

        return $values;
    }

    public static function text(mixed $value): string
    {
        return is_string($value) ? Str::limit(trim($value), 100, '') : '';
    }

    /** @return list<string> */
    private static function options(mixed $value): array
    {
        $options = array_filter((array) $value, fn (mixed $option): bool => is_string($option) && str_contains($option, ':'));

        return array_slice(array_values(array_unique($options)), 0, self::MAX_OPTIONS);
    }

    private static function price(mixed $value): ?float
    {
        return is_numeric($value) ? min(max((float) $value, 0), 9999999) : null;
    }
}
