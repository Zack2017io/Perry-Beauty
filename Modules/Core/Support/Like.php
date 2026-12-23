<?php

namespace Modules\Core\Support;

class Like
{
    /** A "contains" pattern in which % and _ typed by the user are ordinary characters. */
    public static function contains(string $term): string
    {
        return '%'.addcslashes($term, '%_\\').'%';
    }
}
