<?php

namespace Modules\Reviews\Enums;

/**
 * The only grounds for keeping a review off the shop. Being negative is not one of them.
 */
enum RejectReason: string
{
    case Spam = 'spam';
    case Abuse = 'abuse';
    case PersonalData = 'personal_data';
    case OffTopic = 'off_topic';

    public function label(): string
    {
        return match ($this) {
            self::Spam => 'Spam or advertising',
            self::Abuse => 'Abusive or offensive',
            self::PersonalData => 'Shows personal details',
            self::OffTopic => 'Not about the product',
        };
    }
}
