<?php

namespace Modules\Storefront\Enums;

enum SectionType: string
{
    case Hero = 'hero';
    case Collections = 'collections';
    case Products = 'products';
    case Shades = 'shades';
    case Community = 'community';
    case Campaign = 'campaign';

    public function label(): string
    {
        return match ($this) {
            self::Hero => 'Large opening photo and headline',
            self::Collections => 'All collections',
            self::Products => 'Products',
            self::Shades => 'Shade guide',
            self::Community => 'Photos from customer reviews',
            self::Campaign => 'Campaign: photo beside text',
        };
    }

    /** Sections that list records are left out of the shop while there is nothing to list. */
    public function listsRecords(): bool
    {
        return in_array($this, [self::Collections, self::Products, self::Shades, self::Community], true);
    }
}
