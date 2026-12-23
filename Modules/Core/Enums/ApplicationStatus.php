<?php

namespace Modules\Core\Enums;

/** For anything a customer applies for and the store decides on. */
enum ApplicationStatus: string
{
    case Applied = 'applied';
    case Approved = 'approved';
    case Declined = 'declined';
    case Ended = 'ended';
}
