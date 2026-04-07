<?php

namespace Tests\Feature;

use App\Models\Source;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SourceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        // Create tenant and user
        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_index_displays_sources(): void
    {
        $sources = Source::factory()->count(3)->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('sources.index'));

        $response->assertOk();
        $response->assertViewIs('sources.index');
        $response->assertViewHas('sources');

        foreach ($sources as $source) {
            $response->assertSee($source->name);
        }
    }

    public function test_index_only_shows_tenant_sources(): void
    {
        // Create source for current tenant
        $mySource = Source::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'My Source',
        ]);

        // Create source for different tenant
        $otherTenant = Tenant::factory()->create();
        $otherSource = Source::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Source',
        ]);

        $response = $this->actingAs($this->user)->get(route('sources.index'));

        $response->assertOk();
        $response->assertSee('My Source');
        $response->assertDontSee('Other Source');
    }

    public function test_create_displays_form(): void
    {
        $response = $this->actingAs($this->user)->get(route('sources.create'));

        $response->assertOk();
        $response->assertViewIs('sources.create');
        $response->assertViewHas('availableTypes');
        $response->assertSee('Create Source');
    }

    public function test_store_creates_source_with_valid_data(): void
    {
        $data = [
            'name' => 'Test PostgreSQL',
            'type' => 'postgresql',
            'credentials' => [
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'test_db',
                'username' => 'test_user',
                'password' => 'test_pass',
            ],
            'config' => [],
        ];

        $response = $this->actingAs($this->user)->post(route('sources.store'), $data);

        $response->assertRedirect(route('sources.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sources', [
            'name' => 'Test PostgreSQL',
            'type' => 'postgresql',
            'tenant_id' => $this->tenant->id,
        ]);

        // Verify credentials are encrypted
        $source = Source::where('name', 'Test PostgreSQL')->first();
        $this->assertIsArray($source->credentials);
        $this->assertEquals('127.0.0.1', $source->credentials['host']);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('sources.store'), []);

        $response->assertSessionHasErrors(['name', 'type', 'credentials']);
    }

    public function test_store_validates_type(): void
    {
        $data = [
            'name' => 'Test Source',
            'type' => 'invalid_type',
            'credentials' => [],
        ];

        $response = $this->actingAs($this->user)->post(route('sources.store'), $data);

        $response->assertSessionHasErrors('type');
    }

    public function test_store_auto_assigns_tenant_id(): void
    {
        $data = [
            'name' => 'Test PostgreSQL',
            'type' => 'postgresql',
            'credentials' => [
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'test_db',
                'username' => 'test_user',
                'password' => 'test_pass',
            ],
        ];

        $this->actingAs($this->user)->post(route('sources.store'), $data);

        $source = Source::where('name', 'Test PostgreSQL')->first();
        $this->assertEquals($this->tenant->id, $source->tenant_id);
    }

    public function test_show_displays_source(): void
    {
        $source = Source::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('sources.show', $source));

        $response->assertOk();
        $response->assertViewIs('sources.show');
        $response->assertViewHas('source');
        $response->assertSee($source->name);
    }

    public function test_edit_displays_form(): void
    {
        $source = Source::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('sources.edit', $source));

        $response->assertOk();
        $response->assertViewIs('sources.edit');
        $response->assertViewHas('source');
        $response->assertViewHas('availableTypes');
        $response->assertSee($source->name);
    }

    public function test_update_modifies_source(): void
    {
        $source = Source::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Old Name',
        ]);

        $data = [
            'name' => 'Updated Name',
            'type' => 'postgresql',
            'credentials' => [
                'host' => 'updated-host',
                'port' => '5432',
                'database' => 'updated_db',
                'username' => 'updated_user',
                'password' => 'updated_pass',
            ],
            'config' => [],
            'status' => 'active',
        ];

        $response = $this->actingAs($this->user)->put(route('sources.update', $source), $data);

        $response->assertRedirect(route('sources.index'));
        $response->assertSessionHas('success');

        $source->refresh();
        $this->assertEquals('Updated Name', $source->name);
        $this->assertEquals('updated-host', $source->credentials['host']);
    }

    public function test_destroy_deletes_source_without_models(): void
    {
        $source = Source::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('sources.destroy', $source));

        $response->assertRedirect(route('sources.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('sources', ['id' => $source->id]);
    }

    public function test_destroy_prevents_deletion_with_models(): void
    {
        $source = Source::factory()
            ->hasDataModels(2, ['tenant_id' => $this->tenant->id])
            ->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->user)->delete(route('sources.destroy', $source));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('sources', ['id' => $source->id]);
    }

    public function test_test_connection_succeeds_with_valid_credentials(): void
    {
        $data = [
            'type' => 'postgresql',
            'credentials' => [
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'reverse_etl_test',
                'username' => config('database.connections.pgsql.username'),
                'password' => config('database.connections.pgsql.password'),
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('sources.test'), $data);

        $response->assertOk();
        $response->assertJson(['success' => true]);
    }

    public function test_test_connection_fails_with_invalid_credentials(): void
    {
        $data = [
            'type' => 'postgresql',
            'credentials' => [
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'nonexistent_db',
                'username' => 'invalid_user',
                'password' => 'invalid_password',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('sources.test'), $data);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_requires_authentication(): void
    {
        $response = $this->get(route('sources.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_cannot_access_other_tenant_source(): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherSource = Source::factory()->create([
            'tenant_id' => $otherTenant->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('sources.show', $otherSource));

        // Should get 404 because of tenant scope
        $response->assertNotFound();
    }
}
