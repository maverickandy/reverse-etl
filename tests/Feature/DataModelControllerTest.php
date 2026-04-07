<?php

namespace Tests\Feature;

use App\Models\DataModel;
use App\Models\Source;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataModelControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Tenant $tenant;
    protected Source $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->source = Source::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_index_displays_models(): void
    {
        $models = DataModel::factory()->count(3)->create([
            'tenant_id' => $this->tenant->id,
            'source_id' => $this->source->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('models.index'));

        $response->assertOk();
        $response->assertViewIs('models.index');
        $response->assertViewHas('models');

        foreach ($models as $model) {
            $response->assertSee($model->name);
        }
    }

    public function test_index_only_shows_tenant_models(): void
    {
        $myModel = DataModel::factory()->create([
            'tenant_id' => $this->tenant->id,
            'source_id' => $this->source->id,
            'name' => 'My Model',
        ]);

        $otherTenant = Tenant::factory()->create();
        $otherSource = Source::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherModel = DataModel::factory()->create([
            'tenant_id' => $otherTenant->id,
            'source_id' => $otherSource->id,
            'name' => 'Other Model',
        ]);

        $response = $this->actingAs($this->user)->get(route('models.index'));

        $response->assertOk();
        $response->assertSee('My Model');
        $response->assertDontSee('Other Model');
    }

    public function test_create_displays_form(): void
    {
        $response = $this->actingAs($this->user)->get(route('models.create'));

        $response->assertOk();
        $response->assertViewIs('models.create');
        $response->assertViewHas('sources');
        $response->assertSee('Create Data Model');
    }

    public function test_store_creates_model_with_valid_data(): void
    {
        $data = [
            'name' => 'Test Model',
            'description' => 'Test Description',
            'source_id' => $this->source->id,
            'query' => 'SELECT * FROM users',
            'query_type' => 'raw_sql',
            'primary_key' => 'id',
        ];

        $response = $this->actingAs($this->user)->post(route('models.store'), $data);

        $response->assertRedirect(route('models.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('models', [
            'name' => 'Test Model',
            'query_type' => 'raw_sql',
            'tenant_id' => $this->tenant->id,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('models.store'), []);

        $response->assertSessionHasErrors(['name', 'source_id', 'query', 'query_type']);
    }

    public function test_store_validates_source_exists(): void
    {
        $data = [
            'name' => 'Test Model',
            'source_id' => 99999, // Non-existent
            'query' => 'SELECT * FROM users',
            'query_type' => 'raw_sql',
        ];

        $response = $this->actingAs($this->user)->post(route('models.store'), $data);

        $response->assertSessionHasErrors('source_id');
    }

    public function test_update_modifies_model(): void
    {
        $model = DataModel::factory()->create([
            'tenant_id' => $this->tenant->id,
            'source_id' => $this->source->id,
            'name' => 'Old Name',
        ]);

        $data = [
            'name' => 'Updated Name',
            'description' => 'Updated Description',
            'source_id' => $this->source->id,
            'query' => 'SELECT * FROM customers',
            'query_type' => 'raw_sql',
            'primary_key' => 'customer_id',
        ];

        $response = $this->actingAs($this->user)->put(route('models.update', $model), $data);

        $response->assertRedirect(route('models.index'));
        $response->assertSessionHas('success');

        $model->refresh();
        $this->assertEquals('Updated Name', $model->name);
        $this->assertEquals('SELECT * FROM customers', $model->query);
        $this->assertEquals('customer_id', $model->primary_key);
    }

    public function test_destroy_deletes_model_without_syncs(): void
    {
        $model = DataModel::factory()->create([
            'tenant_id' => $this->tenant->id,
            'source_id' => $this->source->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('models.destroy', $model));

        $response->assertRedirect(route('models.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('models', ['id' => $model->id]);
    }

    public function test_preview_returns_query_results(): void
    {
        $data = [
            'source_id' => $this->source->id,
            'query' => "SELECT 1 as id, 'test' as name, 'test@example.com' as email",
        ];

        // Update source credentials to use test database
        $this->source->update([
            'credentials' => [
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'reverse_etl_test',
                'username' => config('database.connections.pgsql.username'),
                'password' => config('database.connections.pgsql.password'),
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('models.preview'), $data);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $responseData = $response->json();
        $this->assertArrayHasKey('columns', $responseData);
        $this->assertArrayHasKey('preview', $responseData);
        $this->assertArrayHasKey('row_count', $responseData);

        $this->assertContains('id', $responseData['columns']);
        $this->assertContains('name', $responseData['columns']);
        $this->assertContains('email', $responseData['columns']);

        $this->assertEquals(1, $responseData['row_count']);
    }

    public function test_preview_adds_limit_to_query(): void
    {
        $data = [
            'source_id' => $this->source->id,
            'query' => "SELECT generate_series(1, 100) as id",
        ];

        $this->source->update([
            'credentials' => [
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'reverse_etl_test',
                'username' => config('database.connections.pgsql.username'),
                'password' => config('database.connections.pgsql.password'),
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('models.preview'), $data);

        $response->assertOk();

        $responseData = $response->json();
        // Should return max 10 rows due to auto LIMIT
        $this->assertLessThanOrEqual(10, $responseData['row_count']);
    }

    public function test_preview_fails_with_invalid_query(): void
    {
        $data = [
            'source_id' => $this->source->id,
            'query' => "SELECT * FROM nonexistent_table",
        ];

        $this->source->update([
            'credentials' => [
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'reverse_etl_test',
                'username' => config('database.connections.pgsql.username'),
                'password' => config('database.connections.pgsql.password'),
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('models.preview'), $data);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_requires_authentication(): void
    {
        $response = $this->get(route('models.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_cannot_access_other_tenant_model(): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherSource = Source::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherModel = DataModel::factory()->create([
            'tenant_id' => $otherTenant->id,
            'source_id' => $otherSource->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('models.show', $otherModel));

        $response->assertNotFound();
    }
}
