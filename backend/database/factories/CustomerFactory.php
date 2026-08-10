<?php

namespace Database\Factories;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('CUS-####')),
            'name' => fake()->company(),
            'trading_name' => fake()->optional()->company(),
            'email' => fake()->companyEmail(),
            'phone' => fake()->numerify('04########'),
            'billing_address_line1' => fake()->streetAddress(),
            'billing_city' => fake()->city(),
            'billing_state' => fake()->randomElement(['NSW', 'VIC', 'QLD', 'WA', 'SA']),
            'billing_postcode' => fake()->numerify('####'),
            'billing_country' => 'AU',
            'status' => CustomerStatus::Active,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
