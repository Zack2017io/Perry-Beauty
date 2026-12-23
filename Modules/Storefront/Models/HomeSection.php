<?php

namespace Modules\Storefront\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Storefront\Enums\SectionType;

#[Fillable(['type', 'heading', 'body', 'photo_path', 'button_label', 'button_url', 'collection_id', 'position', 'is_visible'])]
class HomeSection extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => SectionType::class, 'is_visible' => 'boolean'];
    }
}
