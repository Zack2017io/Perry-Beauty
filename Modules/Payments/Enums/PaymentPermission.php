<?php

namespace Modules\Payments\Enums;

enum PaymentPermission: string
{
    case ManagePayments = 'payments::settings::manage';

    public function label(): string
    {
        return 'Connect Stripe and open or close checkout';
    }
}
