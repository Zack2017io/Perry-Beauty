<?php

namespace Modules\Reviews\Enums;

enum RatingAspect: string
{
    case Quality = 'quality';
    case Softness = 'softness';
    case ColorAccuracy = 'color_accuracy';
    case EaseOfBraiding = 'ease_of_braiding';
    case Packaging = 'packaging';

    public function label(): string
    {
        return match ($this) {
            self::Quality => 'Quality',
            self::Softness => 'Softness',
            self::ColorAccuracy => 'Color accuracy',
            self::EaseOfBraiding => 'Ease of braiding',
            self::Packaging => 'Packaging',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $aspect): array => ['value' => $aspect->value, 'label' => $aspect->label()], self::cases());
    }
}
