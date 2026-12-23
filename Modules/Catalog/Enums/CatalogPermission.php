<?php

namespace Modules\Catalog\Enums;

enum CatalogPermission: string
{
    case ViewProducts = 'catalog::products::view';
    case ManageProducts = 'catalog::products::manage';
    case ManageCollections = 'catalog::collections::manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewProducts => 'View products',
            self::ManageProducts => 'Add and edit products',
            self::ManageCollections => 'Manage collections',
        };
    }
}
