<?php

namespace Modules\Storefront\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\PublicFiles;
use Modules\Storefront\Models\HomeSection;
use Modules\Storefront\Models\MenuLink;
use Modules\Storefront\Models\Page;

class ContentService
{
    public function __construct(private readonly PublicFiles $files) {}

    /** @param  array<string, mixed>  $values */
    public function saveSection(HomeSection $section, array $values, ?UploadedFile $photo): void
    {
        $oldPhoto = $section->photo_path;

        if ($photo) {
            $values['photo_path'] = $this->files->store($photo, 'home');
        }

        $this->save($section, 'home_section', $values);

        if ($photo) {
            $this->files->delete($oldPhoto);
        }
    }

    public function deleteSection(HomeSection $section): void
    {
        $this->delete($section, 'home_section');
        $this->files->delete($section->photo_path);
    }

    /** @param  array<string, mixed>  $values */
    public function savePage(Page $page, array $values): void
    {
        $this->save($page, 'page', $values);
    }

    public function deletePage(Page $page): void
    {
        $this->delete($page, 'page');
    }

    /** @param  list<array{place: string, label: string, url: string}>  $links */
    public function replaceMenu(array $links): void
    {
        DB::transaction(function () use ($links): void {
            $before = $this->menuSnapshot();
            MenuLink::query()->delete();

            foreach ($links as $position => $link) {
                MenuLink::query()->create([...$link, 'position' => $position]);
            }

            AuditEvent::record('menu.updated', changes: ['before' => $before, 'after' => $this->menuSnapshot()]);
        });
    }

    /** @param  array<string, mixed>  $values */
    private function save(Model $model, string $subject, array $values): void
    {
        DB::transaction(function () use ($model, $subject, $values): void {
            $before = $model->exists ? $model->only($model->getFillable()) : null;
            $model->fill($values)->save();

            AuditEvent::record($before ? "{$subject}.updated" : "{$subject}.created", $model, array_filter([
                'before' => $before,
                'after' => $model->only($model->getFillable()),
            ]));
        });
    }

    private function delete(Model $model, string $subject): void
    {
        DB::transaction(function () use ($model, $subject): void {
            $model->delete();

            AuditEvent::record("{$subject}.deleted", $model, ['before' => $model->only($model->getFillable())]);
        });
    }

    /** @return list<array<string, mixed>> */
    private function menuSnapshot(): array
    {
        return MenuLink::query()->orderBy('position')->get(['place', 'label', 'url'])->toArray();
    }
}
