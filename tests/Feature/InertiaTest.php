<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class InertiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_routes_render_inertia_pages(): void
    {
        $this->withoutVite();
        Route::middleware('web')->get('/inertia-test', fn () => Inertia::render('Test', ['name' => 'Perri']));

        // No real pages exist yet, so skip the page file check.
        $this->get('/inertia-test')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Test', false)
                ->where('name', 'Perri'));
    }
}
