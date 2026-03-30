<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'           => fake()->name(),
            'address'        => fake()->address(),
            'contact_number' => fake()->phoneNumber(),
            'role'           => fake()->randomElement(['Manager', 'Developer', 'Designer', 'HR', 'Accountant', 'Sales', 'Support']),
        ];
    }
}
