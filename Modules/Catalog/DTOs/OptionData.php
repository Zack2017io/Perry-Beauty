<?php

namespace Modules\Catalog\DTOs;

final readonly class OptionData
{
    /** @param  list<OptionValueData>  $values */
    public function __construct(
        public ?int $id,
        public string $name,
        public bool $hasSwatches,
        public array $values,
    ) {}
}
