<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        $category = fake()->randomElement(['excavator', 'loader', 'generator', 'compactor', 'telehandler']);

        return [
            'asset_tag' => strtoupper(fake()->unique()->bothify('EQ-####')),
            'name' => ucfirst($category).' '.fake()->bothify('##'),
            'category' => $category,
            'make' => fake()->randomElement(['Caterpillar', 'Komatsu', 'JCB', 'Volvo']),
            'model' => strtoupper(fake()->bothify('??-###')),
            'year' => fake()->numberBetween(2015, 2026),
            'serial_number' => strtoupper(fake()->unique()->bothify('SN#########')),
            'status' => EquipmentStatus::Available,
            'daily_rate' => fake()->randomFloat(2, 150, 2500),
            'notes' => null,
        ];
    }
}
