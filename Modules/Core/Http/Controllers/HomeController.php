<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Container\Attributes\Tag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Contracts\AdminAlert;

class HomeController
{
    /** @param  iterable<AdminAlert>  $alerts */
    public function __construct(#[Tag('admin.alerts')] private readonly iterable $alerts) {}

    public function __invoke(Request $request): Response
    {
        return Inertia::render('admin/Home', [
            'alerts' => collect($this->alerts)->map->for($request->user())->filter()->values(),
        ]);
    }
}
