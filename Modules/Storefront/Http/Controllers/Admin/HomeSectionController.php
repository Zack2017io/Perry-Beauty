<?php

namespace Modules\Storefront\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Models\Collection;
use Modules\Core\Services\Notify;
use Modules\Core\Services\PublicFiles;
use Modules\Storefront\Enums\SectionType;
use Modules\Storefront\Http\Requests\HomeSectionRequest;
use Modules\Storefront\Models\HomeSection;
use Modules\Storefront\Services\ContentService;

class HomeSectionController
{
    public function __construct(
        private readonly ContentService $content,
        private readonly PublicFiles $files,
    ) {}

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(HomeSectionRequest $request): RedirectResponse
    {
        return $this->save(new HomeSection, $request);
    }

    public function edit(HomeSection $section): Response
    {
        return $this->form([
            ...$section->only(['id', 'type', 'heading', 'body', 'button_label', 'button_url', 'collection_id', 'position', 'is_visible']),
            'photoUrl' => $this->files->url($section->photo_path),
        ]);
    }

    public function update(HomeSectionRequest $request, HomeSection $section): RedirectResponse
    {
        return $this->save($section, $request);
    }

    public function destroy(HomeSection $section): RedirectResponse
    {
        $this->content->deleteSection($section);
        Notify::success('The section was deleted.');

        return to_route('admin.content.index');
    }

    /** @param  array<string, mixed>|null  $section */
    private function form(?array $section): Response
    {
        return Inertia::render('admin/content/SectionForm', [
            'section' => $section,
            'nextPosition' => HomeSection::query()->max('position') + 1,
            'types' => array_map(fn (SectionType $type): array => ['value' => $type->value, 'label' => $type->label()], SectionType::cases()),
            'collections' => Collection::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function save(HomeSection $section, HomeSectionRequest $request): RedirectResponse
    {
        $this->content->saveSection($section, $request->values(), $request->file('photo'));
        Notify::success('The home page was updated.');

        return to_route('admin.content.index');
    }
}
