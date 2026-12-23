<?php

namespace Modules\Support\Enums;

enum TicketCategory: string
{
    case ProductQuality = 'product_quality';
    case Delivery = 'delivery';
    case Packaging = 'packaging';
    case CustomerService = 'customer_service';
    case Refunds = 'refunds';
    case Suggestions = 'suggestions';
    case Website = 'website';

    public function label(): string
    {
        return match ($this) {
            self::ProductQuality => 'Product quality',
            self::Delivery => 'Delivery',
            self::Packaging => 'Packaging',
            self::CustomerService => 'Customer service',
            self::Refunds => 'Refunds',
            self::Suggestions => 'Suggestions',
            self::Website => 'Website experience',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $category): array => ['value' => $category->value, 'label' => $category->label()], self::cases());
    }
}
