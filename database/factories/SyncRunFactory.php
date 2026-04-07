<?php

namespace Database\Factories;

use App\Models\Sync;
use App\Models\SyncRun;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class SyncRunFactory extends Factory
{
    protected $model = SyncRun::class;

    public function definition(): array
    {
        return [
            'tenant_id'         => Tenant::factory(),
            'sync_id'           => Sync::factory(),
            'status'            => 'completed',
            'records_extracted' => fake()->numberBetween(0, 1000),
            'records_loaded'    => fake()->numberBetween(0, 1000),
            'records_failed'    => 0,
            'started_at'        => now()->subMinutes(5),
            'completed_at'      => now(),
            'duration_seconds'  => fake()->numberBetween(1, 300),
        ];
    }

    public function failed(): static
    {
        return $this->state([
            'status'         => 'failed',
            'error_message'  => fake()->sentence(),
            'records_failed' => fake()->numberBetween(1, 100),
        ]);
    }

    public function running(): static
    {
        return $this->state([
            'status'       => 'running',
            'started_at'   => now()->subMinutes(1),
            'completed_at' => null,
        ]);
    }
}
