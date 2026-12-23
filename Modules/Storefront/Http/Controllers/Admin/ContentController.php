<?php

namespace Modules\Storefront\Http\Controllers\Admin;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Storefront\Models\HomeSection;
use Modules\Storefront\Models\MenuLink;
use Modules\Storefront\Models\Page;

class ContentController
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/content/Index', [
            'sections' => HomeSection::query()->orderBy('position')->orderBy('id')->get()->map(fn (HomeSection $section): array => [
                ...$section->only(['id', 'heading', 'position', 'is_visible']),
                'type' => $section->type->label(),
            ]),
            'pages' => Page::query()->orderBy('title')->get(['id', 'title', 'slug', 'is_visible']),
            'links' => MenuLink::query()->orderBy('position')->get(['place', 'label', 'url']),
        ]);
    }
}
