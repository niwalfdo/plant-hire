<?php

namespace Database\Factories;

use App\Enums\AssignmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\HireJob;
use App\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentAssignment>
 */
class EquipmentAssignmentFactory extends Factory
{
    protected $model = EquipmentAssignment::class;

    public function definition(): array
    {
        $from = fake()->dateTimeBetween('now', '+14 days');

        return [
            'hire_job_id' => HireJob::factory(),
            'equipment_id' => Equipment::factory(),
            'operator_id' => Operator::factory(),
            'assigned_from' => $from,
            'assigned_to' => (clone $from)->modify('+'.fake()->numberBetween(2, 14).' days'),
            'daily_rate' => fake()->optional()->randomFloat(2, 150, 2500),
            'status' => AssignmentStatus::Scheduled,
            'notes' => null,
        ];
    }
}
