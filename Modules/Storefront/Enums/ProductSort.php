<?php

namespace Modules\Storefront\Enums;

enum ProductSort: string
{
    case Newest = 'newest';
    case PriceLowest = 'price-lowest';
    case PriceHighest = 'price-highest';
    case Name = 'name';

    /** @return array{string, string} Column and direction. */
    public function order(): array
    {
        return match ($this) {
            self::Newest => ['id', 'desc'],
            self::PriceLowest => ['lowest_price', 'asc'],
            self::PriceHighest => ['lowest_price', 'desc'],
            self::Name => ['name', 'asc'],
        };
    }
}
