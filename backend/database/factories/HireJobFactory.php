<?php

namespace Database\Factories;

use App\Enums\HireJobStatus;
use App\Models\Customer;
use App\Models\HireJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HireJob>
 */
class HireJobFactory extends Factory
{
    protected $model = HireJob::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+30 days');

        return [
            'reference' => strtoupper(fake()->unique()->bothify('HJ-######')),
            'customer_id' => Customer::factory(),
            'site_name' => fake()->streetName().' Site',
            'site_address_line1' => fake()->streetAddress(),
            'site_city' => fake()->city(),
            'site_state' => fake()->randomElement(['NSW', 'VIC', 'QLD']),
            'site_postcode' => fake()->numerify('####'),
            'site_country' => 'AU',
            'planned_start_date' => $start,
            'planned_end_date' => (clone $start)->modify('+'.fake()->numberBetween(3, 21).' days'),
            'actual_start_at' => null,
            'actual_end_at' => null,
            'status' => HireJobStatus::Draft,
            'quoted_amount' => fake()->optional()->randomFloat(2, 1000, 50000),
            'created_by' => User::factory(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
