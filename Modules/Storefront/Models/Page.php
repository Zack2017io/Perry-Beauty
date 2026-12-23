<?php

namespace Modules\Storefront\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Core\Models\HasSlug;

/**
 * An information page, such as shipping or returns. The body is Markdown.
 */
#[Fillable(['title', 'body', 'is_visible'])]
class Page extends Model
{
    use HasSlug;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    protected function slugSource(): string
    {
        return $this->title;
    }

    /** HTML that is safe to show: scripts and raw HTML typed in the body are removed. */
    public function html(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
