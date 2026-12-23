<?php

namespace Modules\Catalog\DTOs;

use Illuminate\Http\UploadedFile;

final readonly class CollectionData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public bool $isVisible,
        public ?UploadedFile $photo,
    ) {}
}
