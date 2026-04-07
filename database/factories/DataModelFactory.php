<?php

namespace Database\Factories;

use App\Models\DataModel;
use App\Models\Source;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class DataModelFactory extends Factory
{
    protected $model = DataModel::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'source_id' => Source::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'query' => 'SELECT * FROM users WHERE active = true',
            'query_type' => 'raw_sql',
            'primary_key' => 'id',
        ];
    }
}
