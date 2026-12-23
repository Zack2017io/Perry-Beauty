<?php

namespace Modules\Core\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Uploaded files that anyone may view, in one folder per use: branding, collections, products/{id}.
 */
class PublicFiles
{
    public function store(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, 'public') ?: throw new \RuntimeException("Could not save a file in {$folder}.");
    }

    public function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
