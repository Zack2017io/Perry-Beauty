<?php

namespace Modules\Catalog\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\DTOs\CollectionData;
use Modules\Catalog\Models\Collection;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\PublicFiles;

class CollectionService
{
    private const AUDITED = ['name', 'description', 'is_visible', 'photo_path'];

    public function __construct(private readonly PublicFiles $files) {}

    public function save(Collection $collection, CollectionData $data): void
    {
        $before = $collection->exists ? $collection->only(self::AUDITED) : null;

        $collection->fill(['name' => $data->name, 'description' => $data->description, 'is_visible' => $data->isVisible]);

        if ($data->photo) {
            $collection->photo_path = $this->files->store($data->photo, 'collections');
        }

        DB::transaction(function () use ($collection, $before): void {
            $collection->save();

            AuditEvent::record($before ? 'collection.updated' : 'collection.created', $collection, array_filter([
                'before' => $before,
                'after' => $collection->only(self::AUDITED),
            ]));
        });

        if ($data->photo) {
            $this->files->delete($before['photo_path'] ?? null);
        }
    }

    public function delete(Collection $collection): void
    {
        DB::transaction(function () use ($collection): void {
            $collection->delete();

            AuditEvent::record('collection.deleted', $collection, ['before' => $collection->only(self::AUDITED)]);
        });

        $this->files->delete($collection->photo_path);
    }
}
