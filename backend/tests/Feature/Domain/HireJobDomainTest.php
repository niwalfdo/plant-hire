<?php

namespace Tests\Feature\Domain;

use App\Enums\AssignmentStatus;
use App\Enums\ComplianceDocumentType;
use App\Enums\HireJobStatus;
use App\Models\ComplianceDocument;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\HireJob;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HireJobDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_hire_job_relationships_and_status_history_are_recorded(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $equipment = Equipment::factory()->create();
        $operator = Operator::factory()->create([
            'first_name' => 'Alex',
            'last_name' => 'Nguyen',
        ]);

        $hireJob = HireJob::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $user->id,
            'status' => HireJobStatus::Draft,
        ]);

        $this->assertDatabaseHas('hire_job_status_histories', [
            'hire_job_id' => $hireJob->id,
            'from_status' => null,
            'to_status' => HireJobStatus::Draft->value,
            'notes' => 'Hire job created',
        ]);

        $hireJob->update(['status' => HireJobStatus::Confirmed]);

        $this->assertDatabaseHas('hire_job_status_histories', [
            'hire_job_id' => $hireJob->id,
            'from_status' => HireJobStatus::Draft->value,
            'to_status' => HireJobStatus::Confirmed->value,
        ]);

        $assignment = EquipmentAssignment::factory()->create([
            'hire_job_id' => $hireJob->id,
            'equipment_id' => $equipment->id,
            'operator_id' => $operator->id,
            'status' => AssignmentStatus::Scheduled,
        ]);

        $document = ComplianceDocument::factory()->create([
            'documentable_type' => Equipment::class,
            'documentable_id' => $equipment->id,
            'type' => ComplianceDocumentType::Inspection,
            'uploaded_by' => $user->id,
        ]);

        $hireJob->refresh();
        $equipment->refresh();

        $this->assertTrue($hireJob->customer->is($customer));
        $this->assertTrue($hireJob->creator->is($user));
        $this->assertTrue($hireJob->assignments->contains($assignment));
        $this->assertCount(2, $hireJob->statusHistories);
        $this->assertTrue($equipment->complianceDocuments->contains($document));
        $this->assertSame('Alex Nguyen', $operator->full_name);
    }
}
