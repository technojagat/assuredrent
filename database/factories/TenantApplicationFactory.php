<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TenantApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => User::factory(),
            'property_id' => Property::factory(),

            // important for your system
            'application_id' => 'APP-' . $this->faker->unique()->numberBetween(10000, 99999),

            'status' => 'pending',
        ];
    }
}