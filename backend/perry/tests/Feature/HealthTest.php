<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_json(): void
    {
        $this->get('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_root_has_no_html_page(): void
    {
        $this->get('/')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
