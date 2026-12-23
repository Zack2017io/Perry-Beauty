<?php

namespace Modules\Storefront\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Tests\CreatesUsers;
use Modules\Storefront\Enums\StorefrontPermission;
use Modules\Storefront\Models\HomeSection;
use Modules\Storefront\Models\MenuLink;
use Modules\Storefront\Models\Page;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->actingAs($this->userWith(StorefrontPermission::ManageContent));
    }

    public function test_content_needs_its_permission(): void
    {
        $this->get('/admin/content')->assertOk();
        $this->actingAs($this->userWith())->get('/admin/content')->assertForbidden();
        $this->put('/admin/content/menu', ['links' => []])->assertForbidden();
    }

    public function test_a_section_can_be_added_changed_and_deleted(): void
    {
        $input = ['type' => 'hero', 'heading' => 'Hello', 'position' => 1, 'is_visible' => true];
        $this->post('/admin/content/sections', [...$input, 'photo' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $section = HomeSection::query()->sole();
        $photo = $section->photo_path;
        $this->assertStringStartsWith('home/', $photo);
        $this->get("/admin/content/sections/{$section->id}/edit")->assertInertia(fn ($page) => $page->where('section.heading', 'Hello')->where('section.type', 'hero'));

        $url = "/admin/content/sections/{$section->id}";
        $this->put($url, [...$input, 'button_label' => 'Go'])->assertSessionHasErrors('button_url');
        $this->put($url, [...$input, 'photo' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($photo)->assertExists($section->refresh()->photo_path);

        $this->delete($url)->assertRedirect('/admin/content');
        $this->assertModelMissing($section);
        Storage::disk('public')->assertMissing($section->photo_path);
    }

    public function test_a_page_keeps_its_address_when_renamed(): void
    {
        $this->post('/admin/content/pages', ['title' => 'Returns', 'body' => 'Text', 'is_visible' => true])->assertSessionHasNoErrors();
        $page = Page::query()->sole();
        $this->get("/admin/content/pages/{$page->id}/edit")->assertInertia(fn ($inertia) => $inertia->where('page.body', 'Text'));

        $this->put("/admin/content/pages/{$page->id}", ['title' => 'Refunds', 'body' => 'Text', 'is_visible' => true]);
        $this->assertSame(['Refunds', 'returns'], [$page->refresh()->title, $page->slug]);

        $this->delete("/admin/content/pages/{$page->id}")->assertRedirect('/admin/content');
        $this->assertModelMissing($page);
    }

    public function test_menus_are_saved_in_order_and_refuse_unsafe_addresses(): void
    {
        $link = fn (string $label, string $url): array => ['place' => 'header', 'label' => $label, 'url' => $url];

        $this->put('/admin/content/menu', ['links' => [$link('B', '/products'), $link('A', 'https://example.com/a')]])->assertSessionHasNoErrors();
        $this->assertSame(['B', 'A'], MenuLink::query()->orderBy('position')->pluck('label')->all());

        foreach (['javascript:alert(1)', '//evil.example', '/\\evil.example', 'http://example.com', 'products'] as $url) {
            $this->put('/admin/content/menu', ['links' => [$link('X', $url)]])->assertSessionHasErrors('links.0.url');
        }

        $this->assertSame(2, MenuLink::query()->count());
    }
}
