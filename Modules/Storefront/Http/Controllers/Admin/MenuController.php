<?php

namespace Modules\Storefront\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Modules\Core\Services\Notify;
use Modules\Storefront\Http\Requests\MenuRequest;
use Modules\Storefront\Services\ContentService;

class MenuController
{
    public function __invoke(MenuRequest $request, ContentService $content): RedirectResponse
    {
        $content->replaceMenu(array_values($request->validated('links')));
        Notify::success('Menus saved.');

        return to_route('admin.content.index');
    }
}
