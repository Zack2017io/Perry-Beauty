<?php

namespace Modules\Catalog\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductPhoto;
use Modules\Core\Services\PublicFiles;

class PhotoService
{
    public function __construct(private readonly PublicFiles $files) {}

    /** @param  list<UploadedFile>  $photos */
    public function add(Product $product, array $photos): void
    {
        $position = $product->photos()->max('position') + 1;

        foreach ($photos as $photo) {
            $product->photos()->create([
                'path' => $this->files->store($photo, "products/{$product->id}"),
                'alt' => $product->name,
                'position' => $position++,
            ]);
        }
    }

    /**
     * Saves descriptions, linked option values and the order the photos are listed in.
     *
     * @param  list<array{id: int, alt: string, product_option_value_id: ?int}>  $rows
     */
    public function update(Product $product, array $rows): void
    {
        DB::transaction(function () use ($product, $rows): void {
            foreach ($rows as $position => $row) {
                $product->photos()->whereKey($row['id'])->update([
                    'alt' => $row['alt'],
                    'product_option_value_id' => $row['product_option_value_id'],
                    'position' => $position,
                ]);
            }
        });
    }

    public function delete(ProductPhoto $photo): void
    {
        $photo->delete();
        $this->files->delete($photo->path);
    }
}
