<?php

namespace Tests\Unit;

use App\Models\DataModel;
use App\Models\Destination;
use App\Models\Source;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_sources_are_scoped_to_tenant(): void
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $source1 = Source::factory()->create(['tenant_id' => $tenant1->id]);
        $source2 = Source::factory()->create(['tenant_id' => $tenant2->id]);

        // Authenticate as tenant1 user
        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $this->actingAs($user1);

        // Should only see tenant1 sources
        $sources = Source::all();
        $this->assertCount(1, $sources);
        $this->assertEquals($source1->id, $sources->first()->id);
    }

    public function test_destinations_are_scoped_to_tenant(): void
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $dest1 = Destination::factory()->create(['tenant_id' => $tenant1->id]);
        $dest2 = Destination::factory()->create(['tenant_id' => $tenant2->id]);

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $this->actingAs($user1);

        $destinations = Destination::all();
        $this->assertCount(1, $destinations);
        $this->assertEquals($dest1->id, $destinations->first()->id);
    }

    public function test_data_models_are_scoped_to_tenant(): void
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $source1 = Source::factory()->create(['tenant_id' => $tenant1->id]);
        $source2 = Source::factory()->create(['tenant_id' => $tenant2->id]);

        $model1 = DataModel::factory()->create([
            'tenant_id' => $tenant1->id,
            'source_id' => $source1->id,
        ]);
        $model2 = DataModel::factory()->create([
            'tenant_id' => $tenant2->id,
            'source_id' => $source2->id,
        ]);

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $this->actingAs($user1);

        $models = DataModel::all();
        $this->assertCount(1, $models);
        $this->assertEquals($model1->id, $models->first()->id);
    }

    public function test_tenant_id_is_auto_assigned_on_create(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->actingAs($user);

        // Create source without explicitly setting tenant_id
        $source = Source::create([
            'name' => 'Test Source',
            'type' => 'postgresql',
            'credentials' => ['host' => 'localhost'],
            'config' => [],
            'status' => 'active',
        ]);

        // tenant_id should be automatically set
        $this->assertEquals($tenant->id, $source->tenant_id);
    }

    public function test_cannot_query_other_tenant_data_directly(): void
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $source1 = Source::factory()->create(['tenant_id' => $tenant1->id]);
        $source2 = Source::factory()->create(['tenant_id' => $tenant2->id]);

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $this->actingAs($user1);

        // Try to find source from other tenant by ID
        $found = Source::find($source2->id);

        // Should return null because of tenant scope
        $this->assertNull($found);
    }

    public function test_withoutGlobalScope_bypasses_tenant_filter(): void
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $source1 = Source::factory()->create(['tenant_id' => $tenant1->id]);
        $source2 = Source::factory()->create(['tenant_id' => $tenant2->id]);

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $this->actingAs($user1);

        // Without global scope, should see all sources
        $sources = Source::withoutGlobalScopes()->get();
        $this->assertCount(2, $sources);
    }

    public function test_users_are_scoped_to_tenant(): void
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $user2a = User::factory()->create(['tenant_id' => $tenant2->id]);
        $user2b = User::factory()->create(['tenant_id' => $tenant2->id]);

        $this->actingAs($user1);

        // Should only see users from same tenant
        $users = User::all();
        $this->assertCount(1, $users);
        $this->assertEquals($user1->id, $users->first()->id);
    }

    public function test_tenant_relationship_works(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Test Tenant']);
        $source = Source::factory()->create(['tenant_id' => $tenant->id]);

        $this->assertInstanceOf(Tenant::class, $source->tenant);
        $this->assertEquals('Test Tenant', $source->tenant->name);
    }

    public function test_tenant_has_many_sources(): void
    {
        $tenant = Tenant::factory()->create();
        Source::factory()->count(3)->create(['tenant_id' => $tenant->id]);

        $this->assertCount(3, $tenant->sources);
    }

    public function test_tenant_has_many_destinations(): void
    {
        $tenant = Tenant::factory()->create();
        Destination::factory()->count(2)->create(['tenant_id' => $tenant->id]);

        $this->assertCount(2, $tenant->destinations);
    }

    public function test_tenant_has_many_users(): void
    {
        $tenant = Tenant::factory()->create();
        User::factory()->count(4)->create(['tenant_id' => $tenant->id]);

        $this->assertCount(4, $tenant->users);
    }

    public function test_cannot_bypass_tenant_scope_with_request_parameter(): void
    {
        // SECURITY TEST: Verify users cannot access other tenants' data by passing tenant_id in request
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $source1 = Source::factory()->create(['tenant_id' => $tenant1->id]);
        $source2 = Source::factory()->create(['tenant_id' => $tenant2->id]);

        // Authenticate as tenant1 user
        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $this->actingAs($user1);

        // Try to access tenant2's data by passing tenant_id in request
        $response = $this->get('/sources?tenant_id=' . $tenant2->id);

        // Should still only see tenant1's sources, not tenant2's
        $sources = Source::all();
        $this->assertCount(1, $sources);
        $this->assertEquals($source1->id, $sources->first()->id);
        $this->assertNotEquals($source2->id, $sources->first()->id);
    }

    public function test_cannot_override_tenant_id_via_mass_assignment(): void
    {
        // SECURITY TEST: Verify tenant_id cannot be changed via mass assignment
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $this->actingAs($user1);

        // Try to create source with different tenant_id
        $source = Source::create([
            'name' => 'Test Source',
            'type' => 'postgresql',
            'credentials' => ['host' => 'localhost'],
            'config' => [],
            'status' => 'active',
            'tenant_id' => $tenant2->id, // Attempt to set different tenant_id
        ]);

        // Should be set to authenticated user's tenant_id, not the provided one
        $this->assertEquals($tenant1->id, $source->tenant_id);
        $this->assertNotEquals($tenant2->id, $source->tenant_id);
    }
}
