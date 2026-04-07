<?php

namespace Tests\Feature;

use App\Jobs\ExecuteSyncJob;
use App\Models\DataModel;
use App\Models\Destination;
use App\Models\Source;
use App\Models\Sync;
use App\Models\SyncRun;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SyncControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Tenant $tenant;
    protected Source $source;
    protected DataModel $dataModel;
    protected Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant      = Tenant::factory()->create();
        $this->user        = User::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->source      = Source::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->dataModel   = DataModel::factory()->create([
            'tenant_id' => $this->tenant->id,
            'source_id' => $this->source->id,
        ]);
        $this->destination = Destination::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    private function validSyncData(array $overrides = []): array
    {
        return array_merge([
            'name'           => 'Test Sync',
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
            'sync_mode'      => 'insert',
            'schedule_type'  => 'manual',
            'field_mappings' => ['id' => 'id', 'name' => 'name'],
        ], $overrides);
    }

    public function test_index_shows_syncs(): void
    {
        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('syncs.index'));

        $response->assertOk();
        $response->assertViewIs('syncs.index');
        $response->assertSee($sync->name);
    }

    public function test_index_only_shows_tenant_syncs(): void
    {
        $mySync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
            'name'           => 'My Sync',
        ]);

        $otherTenant = Tenant::factory()->create();
        $otherSource = Source::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherModel  = DataModel::factory()->create([
            'tenant_id' => $otherTenant->id,
            'source_id' => $otherSource->id,
        ]);
        $otherDest   = Destination::factory()->create(['tenant_id' => $otherTenant->id]);
        Sync::factory()->create([
            'tenant_id'      => $otherTenant->id,
            'model_id'       => $otherModel->id,
            'destination_id' => $otherDest->id,
            'name'           => 'Other Sync',
        ]);

        $response = $this->actingAs($this->user)->get(route('syncs.index'));

        $response->assertSee('My Sync');
        $response->assertDontSee('Other Sync');
    }

    public function test_create_shows_form(): void
    {
        $response = $this->actingAs($this->user)->get(route('syncs.create'));

        $response->assertOk();
        $response->assertViewIs('syncs.create');
        $response->assertViewHas('dataModels');
        $response->assertViewHas('destinations');
    }

    public function test_store_creates_sync(): void
    {
        $response = $this->actingAs($this->user)->post(route('syncs.store'), $this->validSyncData());

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('syncs', [
            'name'           => 'Test Sync',
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
            'sync_mode'      => 'insert',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('syncs.store'), []);

        $response->assertSessionHasErrors(['name', 'model_id', 'destination_id', 'sync_mode', 'schedule_type']);
    }

    public function test_store_sets_null_next_run_at_for_manual(): void
    {
        $this->actingAs($this->user)->post(route('syncs.store'), $this->validSyncData(['schedule_type' => 'manual']));

        $sync = Sync::where('name', 'Test Sync')->first();
        $this->assertNull($sync->next_run_at);
    }

    public function test_store_sets_next_run_at_for_hourly(): void
    {
        $this->actingAs($this->user)->post(route('syncs.store'), $this->validSyncData(['schedule_type' => 'hourly']));

        $sync = Sync::where('name', 'Test Sync')->first();
        $this->assertNotNull($sync->next_run_at);
        $this->assertTrue($sync->next_run_at->isFuture());
    }

    public function test_show_displays_sync_with_run_history(): void
    {
        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);
        SyncRun::factory()->create(['tenant_id' => $this->tenant->id, 'sync_id' => $sync->id]);

        $response = $this->actingAs($this->user)->get(route('syncs.show', $sync));

        $response->assertOk();
        $response->assertViewIs('syncs.show');
        $response->assertSee($sync->name);
    }

    public function test_edit_shows_form(): void
    {
        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('syncs.edit', $sync));

        $response->assertOk();
        $response->assertViewIs('syncs.edit');
        $response->assertSee($sync->name);
    }

    public function test_update_modifies_sync(): void
    {
        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
            'name'           => 'Old Name',
        ]);

        $this->actingAs($this->user)->put(route('syncs.update', $sync), $this->validSyncData(['name' => 'New Name']));

        $this->assertEquals('New Name', $sync->fresh()->name);
    }

    public function test_destroy_soft_deletes_sync(): void
    {
        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('syncs.destroy', $sync));

        $response->assertRedirect(route('syncs.index'));
        $this->assertSoftDeleted('syncs', ['id' => $sync->id]);
    }

    public function test_destroy_prevented_if_sync_is_running(): void
    {
        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);
        SyncRun::factory()->running()->create(['tenant_id' => $this->tenant->id, 'sync_id' => $sync->id]);

        $response = $this->actingAs($this->user)->delete(route('syncs.destroy', $sync));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('syncs', ['id' => $sync->id, 'deleted_at' => null]);
    }

    public function test_trigger_dispatches_job(): void
    {
        Queue::fake();

        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
            'status'         => 'active',
        ]);

        $this->actingAs($this->user)->post(route('syncs.trigger', $sync));

        Queue::assertPushed(ExecuteSyncJob::class, fn ($job) => $job->syncId === $sync->id);
    }

    public function test_trigger_rejected_if_already_running(): void
    {
        Queue::fake();

        $sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
            'status'         => 'active',
        ]);
        SyncRun::factory()->running()->create(['tenant_id' => $this->tenant->id, 'sync_id' => $sync->id]);

        $this->actingAs($this->user)->post(route('syncs.trigger', $sync));

        Queue::assertNothingPushed();
    }

    public function test_trigger_rejected_if_paused(): void
    {
        Queue::fake();

        $sync = Sync::factory()->paused()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);

        $response = $this->actingAs($this->user)->post(route('syncs.trigger', $sync));

        $response->assertSessionHas('error');
        Queue::assertNothingPushed();
    }

    public function test_pause_sets_status_paused(): void
    {
        $sync = Sync::factory()->active()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);

        $this->actingAs($this->user)->patch(route('syncs.pause', $sync));

        $this->assertEquals('paused', $sync->fresh()->status);
    }

    public function test_resume_sets_status_active(): void
    {
        $sync = Sync::factory()->paused()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $this->dataModel->id,
            'destination_id' => $this->destination->id,
        ]);

        $this->actingAs($this->user)->patch(route('syncs.resume', $sync));

        $this->assertEquals('active', $sync->fresh()->status);
    }

    public function test_cannot_access_other_tenant_sync(): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherSource = Source::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherModel  = DataModel::factory()->create([
            'tenant_id' => $otherTenant->id,
            'source_id' => $otherSource->id,
        ]);
        $otherDest = Destination::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherSync = Sync::factory()->create([
            'tenant_id'      => $otherTenant->id,
            'model_id'       => $otherModel->id,
            'destination_id' => $otherDest->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('syncs.show', $otherSync));

        $response->assertNotFound();
    }

    public function test_requires_authentication(): void
    {
        $response = $this->get(route('syncs.index'));
        $response->assertRedirect(route('login'));
    }
}
