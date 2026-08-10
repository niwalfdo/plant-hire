<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_expected_payload(): void
    {
        $response = $this->getJson('/api/health');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'service',
                'checks' => [
                    'database',
                ],
            ])
            ->assertJson([
                'status' => 'ok',
                'service' => 'plant-hire-api',
                'checks' => [
                    'database' => 'ok',
                ],
            ]);
    }
}
