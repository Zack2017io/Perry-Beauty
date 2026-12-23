<?php

namespace Modules\Reviews\Enums;

enum ReviewPermission: string
{
    case ModerateReviews = 'reviews::reviews::moderate';

    public function label(): string
    {
        return 'Check and answer reviews';
    }
}
