<?php

namespace Database\Factories;

use App\Enums\OperatorStatus;
use App\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Operator>
 */
class OperatorFactory extends Factory
{
    protected $model = Operator::class;

    public function definition(): array
    {
        return [
            'employee_code' => strtoupper(fake()->unique()->bothify('OP-###')),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('04########'),
            'licence_number' => strtoupper(fake()->bothify('LIC######')),
            'status' => OperatorStatus::Active,
            'hired_on' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'notes' => null,
        ];
    }
}
