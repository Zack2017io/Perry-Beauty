<?php

namespace Modules\Core\Models;

use Illuminate\Support\Str;

/**
 * Gives a new record a unique web address from its name. It never changes, so links keep working.
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::creating(function (self $model): void {
            $model->slug ??= self::uniqueSlug($model->slugSource());
        });
    }

    protected function slugSource(): string
    {
        return $this->name;
    }

    private static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: Str::lower(Str::random(8));
        $slug = $base;

        for ($number = 2; self::query()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
