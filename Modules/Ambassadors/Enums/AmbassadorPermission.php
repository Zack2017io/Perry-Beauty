<?php

namespace Modules\Ambassadors\Enums;

enum AmbassadorPermission: string
{
    case ManageAmbassadors = 'ambassadors::ambassadors::manage';
    case PayAmbassadors = 'ambassadors::payouts::manage';
    case ManageProgram = 'ambassadors::program::manage';

    public function label(): string
    {
        return match ($this) {
            self::ManageAmbassadors => 'See, approve and change ambassadors',
            self::PayAmbassadors => 'See how ambassadors want to be paid, and record payouts',
            self::ManageProgram => 'Set the rules and files of the ambassador program',
        };
    }
}
