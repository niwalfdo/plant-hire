<?php

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_customers(): void
    {
        $this->getJson('/api/customers')->assertUnauthorized();
    }

    public function test_user_can_manage_customers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/customers', [
                'code' => 'CUS-2001',
                'name' => 'Ridgeway Earthworks',
                'email' => 'ops@ridgeway.test',
                'status' => 'active',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'CUS-2001');

        $customer = Customer::query()->firstOrFail();

        $this->actingAs($user)
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($user)
            ->putJson("/api/customers/{$customer->id}", [
                'name' => 'Ridgeway Earthworks Pty Ltd',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ridgeway Earthworks Pty Ltd');

        $this->actingAs($user)
            ->deleteJson("/api/customers/{$customer->id}")
            ->assertNoContent();

        $this->assertSoftDeleted($customer);
    }
}
