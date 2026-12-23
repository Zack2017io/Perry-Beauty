<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Enums\CatalogPermission;
use Modules\Catalog\Models\Collection;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Tests\CreatesUsers;
use Tests\TestCase;

class CollectionTest extends TestCase
{
    use CreatesProducts, CreatesUsers, RefreshDatabase;

    public function test_a_collection_can_be_added_changed_and_deleted_without_its_products(): void
    {
        Storage::fake('public');
        $this->actingAs($this->userWith(CatalogPermission::ManageCollections));
        $input = ['name' => 'French Luxe', 'description' => 'Curls', 'is_visible' => true];

        $this->post('/admin/collections', [...$input, 'photo' => UploadedFile::fake()->image('a.jpg')])->assertRedirect('/admin/collections');
        $collection = Collection::query()->sole();
        $oldPhoto = $collection->photo_path;
        Storage::disk('public')->assertExists($oldPhoto);

        $this->put("/admin/collections/{$collection->id}", [...$input, 'is_visible' => false, 'photo' => UploadedFile::fake()->image('b.jpg')])
            ->assertSessionHasNoErrors();
        $collection->refresh();
        $this->assertFalse($collection->is_visible);
        Storage::disk('public')->assertMissing($oldPhoto)->assertExists($collection->photo_path);

        $product = $this->product();
        $collection->products()->attach($product);
        $this->delete("/admin/collections/{$collection->id}")->assertRedirect('/admin/collections');
        $this->assertModelMissing($collection);
        $this->assertModelExists($product);
        Storage::disk('public')->assertMissing($collection->photo_path);
    }
}
