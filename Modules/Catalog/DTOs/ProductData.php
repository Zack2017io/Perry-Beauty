<?php

namespace Modules\Catalog\DTOs;

use Modules\Catalog\Enums\ProductStatus;

final readonly class ProductData
{
    /**
     * @param  list<array{name: string, value: string}>  $specifications
     * @param  list<int>  $collectionIds
     */
    public function __construct(
        public string $name,
        public ?string $description,
        public ProductStatus $status,
        public string $skuPrefix,
        public array $specifications,
        public array $collectionIds,
        public bool $isGiftCard = false,
    ) {}
}
