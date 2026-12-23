<?php

namespace Modules\Core\Services;

use Closure;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Photos and videos sent in by customers. They are kept private and served by a controller that
 * decides who may see them.
 */
class CustomerMedia
{
    public const MAX_FILES = 6;

    private const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    private const MAX_PHOTO_KB = 10240;

    private const MAX_VIDEO_KB = 20480;

    private const MAX_SIDE = 8200;

    private const SAVED_SIDE = 2000;

    /** @return array<string, list<mixed>> Validation for a list of files named "media". */
    public static function rules(): array
    {
        return [
            'media' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'media.*' => ['bail', 'file', self::checkFile(...)],
        ];
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<array{path: string, type: string}>
     */
    public function store(array $files, string $folder): array
    {
        return array_map(fn (UploadedFile $file): array => self::isVideo($file)
            ? ['path' => $this->storeVideo($file, $folder), 'type' => 'video']
            : ['path' => $this->storePhoto($file, $folder), 'type' => 'photo'], $files);
    }

    // shortcut: reads from this server's disk, use temporary links when files move to cloud storage
    public function response(string $path): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, max-age=3600']);
    }

    private static function checkFile(string $attribute, UploadedFile $file, Closure $fail): void
    {
        $isVideo = self::isVideo($file);
        $size = $isVideo ? [1, 1] : (@getimagesize($file->getRealPath()) ?: [PHP_INT_MAX, PHP_INT_MAX]);

        if (! $isVideo && ! in_array($file->getMimeType(), self::PHOTO_TYPES, true)) {
            $fail('Add JPG, PNG or WebP photos, or MP4, WebM or MOV videos.');
        } elseif ($file->getSize() > 1024 * ($isVideo ? self::MAX_VIDEO_KB : self::MAX_PHOTO_KB)) {
            $fail('Photos can be up to 10 MB and videos up to 20 MB.');
        } elseif (max($size[0], $size[1]) > self::MAX_SIDE) {
            $fail('This photo cannot be read or is too large.');
        }
    }

    private static function isVideo(UploadedFile $file): bool
    {
        return isset(self::VIDEO_TYPES[$file->getMimeType()]);
    }

    // shortcut: a video keeps any details its camera saved, strip them with ffmpeg if a server has it
    private function storeVideo(UploadedFile $file, string $folder): string
    {
        return $file->storeAs($folder, Str::random(40).'.'.self::VIDEO_TYPES[$file->getMimeType()], 'local')
            ?: throw new \RuntimeException("Could not save a video in {$folder}.");
    }

    /** Draws the photo again, smaller, which drops hidden details such as where it was taken. */
    private function storePhoto(UploadedFile $file, string $folder): string
    {
        // A photo from a recent phone needs more memory unpacked than a normal request may use.
        ini_set('memory_limit', '512M');

        $photo = @imagecreatefromstring($file->getContent())
            ?: throw ValidationException::withMessages(['media' => 'One of the photos cannot be read.']);

        ob_start();
        imagejpeg($this->shrink($this->turnUpright($photo, $file)), quality: 85);
        $path = "{$folder}/".Str::random(40).'.jpg';

        return Storage::disk('local')->put($path, ob_get_clean()) ? $path : throw new \RuntimeException("Could not save {$path}.");
    }

    /** Phones save photos sideways with a note on how to turn them, and that note is about to go. */
    private function turnUpright(GdImage $photo, UploadedFile $file): GdImage
    {
        $orientation = $file->getMimeType() === 'image/jpeg' ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($photo, $angle, 0) : $photo;
    }

    private function shrink(GdImage $photo): GdImage
    {
        [$width, $height] = [imagesx($photo), imagesy($photo)];
        $scale = min(1, self::SAVED_SIDE / max($width, $height));
        $small = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

        // White behind see-through areas, which JPG would turn black.
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
        imagecopyresampled($small, $photo, 0, 0, 0, 0, imagesx($small), imagesy($small), $width, $height);

        return $small;
    }
}
