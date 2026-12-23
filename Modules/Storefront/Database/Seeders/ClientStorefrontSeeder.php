<?php

namespace Modules\Storefront\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Database\Seeders\ClientCatalogSeeder;
use Modules\Core\Models\Setting;
use Modules\Storefront\Enums\MenuPlace;
use Modules\Storefront\Enums\SectionType;
use Modules\Storefront\Models\HomeSection;
use Modules\Storefront\Models\MenuLink;

/**
 * Loads Perri Beauty's brand, menu and home page wording from the client's specification, once.
 * From then on it is edited in the admin.
 */
class ClientStorefrontSeeder extends Seeder
{
    private const ANNOUNCEMENT = 'International shipping: USA, Canada, UK, Australia';

    private const SECTIONS = [
        [SectionType::Hero, 'Every Strand. A Statement.', 'Shop the Collection', '/products'],
        [SectionType::Collections, 'Explore Our Collections', null, null],
        [SectionType::Products, 'The Signature Edit', 'Shop All', '/products'],
        [SectionType::Shades, 'Discover Your Shade', 'Color Guide', '/shades'],
        [SectionType::Community, 'The Perri Beauty Community', 'Customer Reviews', '/reviews'],
    ];

    private const MENUS = [
        'header' => ['Shop All' => '/products', 'Collections' => '/collections', 'Color Guide' => '/shades'],
        'footer' => ['Customer Reviews' => '/reviews', 'Help & Feedback' => '/help'],
    ];

    public function run(): void
    {
        $this->call(ClientCatalogSeeder::class);
        $this->saveBrand();

        if (HomeSection::query()->doesntExist()) {
            $this->addSections();
        }

        foreach (MenuPlace::cases() as $place) {
            if (MenuLink::query()->where('place', $place)->doesntExist()) {
                $this->addMenu($place);
            }
        }
    }

    private function saveBrand(): void
    {
        foreach (array_filter([...config('store'), 'announcement' => self::ANNOUNCEMENT], fn (mixed $value): bool => $value !== null) as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function addSections(): void
    {
        foreach (self::SECTIONS as $index => [$type, $heading, $label, $url]) {
            HomeSection::query()->create(['type' => $type, 'heading' => $heading, 'button_label' => $label, 'button_url' => $url, 'position' => $index + 1]);
        }
    }

    private function addMenu(MenuPlace $place): void
    {
        $links = self::MENUS[$place->value];

        foreach (array_keys($links) as $position => $label) {
            MenuLink::query()->create(['place' => $place, 'label' => $label, 'url' => $links[$label], 'position' => $position]);
        }
    }
}
