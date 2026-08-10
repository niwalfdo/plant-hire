<?php

namespace Tests\Feature\Api;

use App\Enums\EquipmentStatus;
use App\Enums\HireJobStatus;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\HireJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HireJobApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_hire_job_transition_and_assign_equipment(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $equipment = Equipment::factory()->create([
            'status' => EquipmentStatus::Available,
            'daily_rate' => 500,
        ]);

        $create = $this->actingAs($user)->postJson('/api/hire-jobs', [
            'reference' => 'HJ-200001',
            'customer_id' => $customer->id,
            'site_name' => 'Coastal Bridge Works',
            'planned_start_date' => now()->toDateString(),
            'planned_end_date' => now()->addDays(7)->toDateString(),
            'quoted_amount' => 8400,
        ]);

        $create->assertCreated()->assertJsonPath('data.status', 'draft');
        $hireJobId = $create->json('data.id');

        $this->actingAs($user)
            ->postJson("/api/hire-jobs/{$hireJobId}/transition", ['status' => 'quoted'])
            ->assertOk()
            ->assertJsonPath('data.status', 'quoted');

        $this->actingAs($user)
            ->postJson("/api/hire-jobs/{$hireJobId}/transition", ['status' => 'confirmed'])
            ->assertOk();

        $this->actingAs($user)
            ->postJson("/api/hire-jobs/{$hireJobId}/transition", ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->actingAs($user)
            ->postJson("/api/hire-jobs/{$hireJobId}/assignments", [
                'equipment_id' => $equipment->id,
                'assigned_from' => now()->toIso8601String(),
                'assigned_to' => now()->addDays(5)->toIso8601String(),
                'daily_rate' => 500,
                'status' => 'active',
            ])
            ->assertCreated()
            ->assertJsonPath('data.equipment_id', $equipment->id);

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => EquipmentStatus::OnHire->value,
        ]);

        $this->actingAs($user)
            ->postJson("/api/hire-jobs/{$hireJobId}/transition", ['status' => 'draft'])
            ->assertUnprocessable();

        $this->assertSame(HireJobStatus::InProgress, HireJob::query()->findOrFail($hireJobId)->status);
    }
}
