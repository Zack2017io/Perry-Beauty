<?php

namespace Modules\Storefront\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Storefront\Enums\MenuPlace;

#[Fillable(['place', 'label', 'url', 'position'])]
class MenuLink extends Model
{
    /** Addresses a link may have: a page of this shop, another secure site, or an email address. */
    public const URL_RULE = 'regex:~^(/(?![/\\\\])|https://|mailto:)[^\s\\\\]*$~';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['place' => MenuPlace::class];
    }
}
