<?php

namespace Database\Factories;

use App\Models\Destination;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class DestinationFactory extends Factory
{
    protected $model = Destination::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->company() . ' Webhook',
            'type' => 'webhook',
            'credentials' => [
                'auth_type' => 'bearer',
                'auth_value' => fake()->sha256(),
                'timeout' => 30,
                'max_retries' => 3,
            ],
            'config' => [
                'url' => fake()->url(),
                'batch_mode' => true,
            ],
            'status' => 'active',
            'last_tested_at' => now(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
