<?php

namespace Database\Factories;

use App\Models\DataModel;
use App\Models\Destination;
use App\Models\Sync;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class SyncFactory extends Factory
{
    protected $model = Sync::class;

    public function definition(): array
    {
        return [
            'tenant_id'       => Tenant::factory(),
            'model_id'        => DataModel::factory(),
            'destination_id'  => Destination::factory(),
            'name'            => fake()->words(3, true) . ' Sync',
            'sync_mode'       => fake()->randomElement(['insert', 'upsert', 'update']),
            'schedule_type'   => 'manual',
            'schedule_config' => [],
            'field_mappings'  => [],
            'status'          => 'active',
            'last_run_at'     => null,
            'next_run_at'     => null,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }

    public function paused(): static
    {
        return $this->state(['status' => 'paused']);
    }

    public function hourly(): static
    {
        return $this->state([
            'schedule_type' => 'hourly',
            'next_run_at'   => now()->addHour(),
        ]);
    }
}
