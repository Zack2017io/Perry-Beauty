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
    ];

    private const HEADER = ['Shop All' => '/products', 'Collections' => '/collections', 'Color Guide' => '/shades'];

    public function run(): void
    {
        $this->call(ClientCatalogSeeder::class);
        $this->saveBrand();

        if (HomeSection::query()->doesntExist()) {
            $this->addSections();
        }

        if (MenuLink::query()->doesntExist()) {
            $this->addMenu();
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

    private function addMenu(): void
    {
        foreach (array_keys(self::HEADER) as $position => $label) {
            MenuLink::query()->create(['place' => MenuPlace::Header, 'label' => $label, 'url' => self::HEADER[$label], 'position' => $position]);
        }
    }
}
