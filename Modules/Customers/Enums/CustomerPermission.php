<?php

namespace Modules\Customers\Enums;

enum CustomerPermission: string
{
    case ViewCustomers = 'customers::customers::view';

    public function label(): string
    {
        return 'View customers';
    }
}
