<?php

namespace Modules\Storefront\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Storefront\Http\Requests\PageRequest;
use Modules\Storefront\Models\Page;
use Modules\Storefront\Services\ContentService;

class PageController
{
    public function __construct(private readonly ContentService $content) {}

    public function create(): Response
    {
        return Inertia::render('admin/content/PageForm', ['page' => null]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        return $this->save(new Page, $request);
    }

    public function edit(Page $page): Response
    {
        return Inertia::render('admin/content/PageForm', ['page' => $page->only(['id', 'title', 'slug', 'body', 'is_visible'])]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        return $this->save($page, $request);
    }

    public function destroy(Page $page): RedirectResponse
    {
        $this->content->deletePage($page);
        Notify::success("{$page->title} was deleted.");

        return to_route('admin.content.index');
    }

    private function save(Page $page, PageRequest $request): RedirectResponse
    {
        $this->content->savePage($page, $request->validated());
        Notify::success("{$page->title} was saved.");

        return to_route('admin.content.index');
    }
}
