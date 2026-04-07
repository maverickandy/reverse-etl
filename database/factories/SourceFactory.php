<?php

namespace Database\Factories;

use App\Models\Source;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class SourceFactory extends Factory
{
    protected $model = Source::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->company() . ' Database',
            'type' => 'postgresql',
            'credentials' => [
                'host' => fake()->ipv4(),
                'port' => '5432',
                'database' => fake()->word(),
                'username' => fake()->userName(),
                'password' => fake()->password(),
            ],
            'config' => [],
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
