<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_fetch_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'demo@plant-hire.local',
            'password' => 'password',
        ]);

        $this->postJson('/login', [
            'email' => 'demo@plant-hire.local',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'demo@plant-hire.local',
            'password' => 'password',
        ]);

        $this->postJson('/login', [
            'email' => 'demo@plant-hire.local',
            'password' => 'wrong-password',
        ])->assertUnprocessable();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/logout')
            ->assertOk();
    }
}
