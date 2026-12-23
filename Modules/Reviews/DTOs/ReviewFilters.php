<?php

namespace Modules\Reviews\DTOs;

use Illuminate\Http\Request;

/**
 * What a shopper asked for. Anything that makes no sense is ignored, never an error.
 */
final readonly class ReviewFilters
{
    public function __construct(
        public ?string $product,
        public ?int $rating,
        public ?string $variant,
        public bool $withMedia,
        public bool $mostHelpfulFirst,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $text = fn (string $key): ?string => is_string($request->query($key)) && $request->query($key) !== '' ? $request->query($key) : null;

        return new self(
            product: $text('product'),
            rating: in_array($text('rating'), ['1', '2', '3', '4', '5'], true) ? (int) $text('rating') : null,
            variant: $text('variant'),
            withMedia: $text('media') === '1',
            mostHelpfulFirst: $text('sort') === 'helpful',
        );
    }
}
