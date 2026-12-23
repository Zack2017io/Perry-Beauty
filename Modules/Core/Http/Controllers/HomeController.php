<?php

namespace Modules\Core\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class HomeController
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/Home');
    }
}
