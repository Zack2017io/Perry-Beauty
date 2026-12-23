<?php

namespace Modules\Storefront\Enums;

enum StorefrontPermission: string
{
    case ManageContent = 'storefront::content::manage';

    public function label(): string
    {
        return 'Manage the home page, menus and information pages';
    }
}
