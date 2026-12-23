<?php

namespace Modules\Ambassadors\Enums;

enum AmbassadorStatus: string
{
    case Applied = 'applied';
    case Approved = 'approved';
    case Declined = 'declined';
    case Ended = 'ended';
}
