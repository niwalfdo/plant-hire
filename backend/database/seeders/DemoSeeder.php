<?php

namespace Database\Seeders;

use App\Enums\AssignmentStatus;
use App\Enums\ComplianceDocumentType;
use App\Enums\EquipmentStatus;
use App\Enums\HireJobStatus;
use App\Models\ComplianceDocument;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\HireJob;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'demo@plant-hire.local'],
            [
                'name' => 'Demo Dispatcher',
                'password' => 'password',
            ],
        );

        $customer = Customer::factory()->create([
            'code' => 'CUS-1001',
            'name' => 'Harbour Civil Pty Ltd',
            'trading_name' => 'Harbour Civil',
        ]);

        $excavator = Equipment::factory()->create([
            'asset_tag' => 'EQ-1001',
            'name' => '20t Excavator',
            'category' => 'excavator',
            'status' => EquipmentStatus::OnHire,
            'daily_rate' => 850,
        ]);

        $generator = Equipment::factory()->create([
            'asset_tag' => 'EQ-1002',
            'name' => '100kVA Generator',
            'category' => 'generator',
            'status' => EquipmentStatus::Available,
            'daily_rate' => 320,
        ]);

        $operator = Operator::factory()->create([
            'employee_code' => 'OP-101',
            'first_name' => 'Alex',
            'last_name' => 'Nguyen',
        ]);

        $hireJob = HireJob::factory()->create([
            'reference' => 'HJ-100001',
            'customer_id' => $customer->id,
            'site_name' => 'Bay Street Widening',
            'status' => HireJobStatus::Confirmed,
            'created_by' => $user->id,
            'quoted_amount' => 12500,
        ]);

        $hireJob->update([
            'status' => HireJobStatus::InProgress,
            'actual_start_at' => now()->subDay(),
        ]);

        EquipmentAssignment::factory()->create([
            'hire_job_id' => $hireJob->id,
            'equipment_id' => $excavator->id,
            'operator_id' => $operator->id,
            'assigned_from' => now()->subDay(),
            'assigned_to' => now()->addDays(10),
            'daily_rate' => 850,
            'status' => AssignmentStatus::Active,
        ]);

        ComplianceDocument::factory()->create([
            'documentable_type' => Equipment::class,
            'documentable_id' => $excavator->id,
            'type' => ComplianceDocumentType::Inspection,
            'title' => 'Annual plant inspection',
            'uploaded_by' => $user->id,
        ]);

        ComplianceDocument::factory()->create([
            'documentable_type' => Operator::class,
            'documentable_id' => $operator->id,
            'type' => ComplianceDocumentType::Licence,
            'title' => 'HRWL excavator licence',
            'uploaded_by' => $user->id,
        ]);

        Equipment::factory()->count(3)->create();
        Customer::factory()->count(2)->create();
        Operator::factory()->count(2)->create();

        // Keep an available generator in the demo fleet for later booking flows.
        $generator->refresh();
    }
}
