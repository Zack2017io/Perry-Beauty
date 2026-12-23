<?php

namespace Modules\Storefront\Services;

use Modules\Core\Services\PublicFiles;
use Modules\Storefront\Contracts\CommunityPhotos;
use Modules\Storefront\Enums\SectionType;
use Modules\Storefront\Models\HomeSection;
use Modules\Storefront\Repositories\ShopProducts;

class HomePage
{
    private const PRODUCT_COUNT = 8;

    private const PHOTO_COUNT = 8;

    public function __construct(
        private readonly CollectionPresenter $collections,
        private readonly CommunityPhotos $communityPhotos,
        private readonly OptionGuide $optionGuide,
        private readonly ProductPresenter $presenter,
        private readonly PublicFiles $files,
        private readonly ShopProducts $products,
    ) {}

    /** @return list<array<string, mixed>> */
    public function sections(): array
    {
        return HomeSection::query()->where('is_visible', true)->orderBy('position')->orderBy('id')->get()
            ->map(fn (HomeSection $section): array => [
                ...$section->only(['id', 'type', 'heading', 'body', 'button_label', 'button_url']),
                'photoUrl' => $this->files->url($section->photo_path),
                'items' => $this->items($section),
            ])
            ->reject(fn (array $section): bool => $section['type']->listsRecords() && $section['items'] === [])
            ->values()->all();
    }

    /** @return list<array<string, mixed>> */
    private function items(HomeSection $section): array
    {
        return match ($section->type) {
            SectionType::Collections => $this->collections->visible(),
            SectionType::Products => $this->presenter->cards($this->products->newest(self::PRODUCT_COUNT, $section->collection_id)),
            SectionType::Shades => $this->optionGuide->shades(),
            SectionType::Community => $this->communityPhotos->latest(self::PHOTO_COUNT),
            default => [],
        };
    }
}
