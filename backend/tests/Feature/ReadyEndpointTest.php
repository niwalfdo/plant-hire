<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadyEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_ready_endpoint_returns_expected_payload(): void
    {
        $response = $this->getJson('/api/ready');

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
                'status' => 'ready',
                'service' => 'plant-hire-api',
                'checks' => [
                    'database' => 'ok',
                ],
            ]);
    }
}
