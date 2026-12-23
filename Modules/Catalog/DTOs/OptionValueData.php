<?php

namespace Modules\Catalog\DTOs;

final readonly class OptionValueData
{
    public function __construct(
        public ?int $id,
        public string $name,
        public ?string $code,
        public ?string $swatch,
    ) {}
}
