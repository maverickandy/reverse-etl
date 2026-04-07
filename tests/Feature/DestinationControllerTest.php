<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DestinationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_index_displays_destinations(): void
    {
        $destinations = Destination::factory()->count(3)->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('destinations.index'));

        $response->assertOk();
        $response->assertViewIs('destinations.index');
        $response->assertViewHas('destinations');

        foreach ($destinations as $destination) {
            $response->assertSee($destination->name);
        }
    }

    public function test_index_only_shows_tenant_destinations(): void
    {
        $myDestination = Destination::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'My Destination',
        ]);

        $otherTenant = Tenant::factory()->create();
        $otherDestination = Destination::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Destination',
        ]);

        $response = $this->actingAs($this->user)->get(route('destinations.index'));

        $response->assertOk();
        $response->assertSee('My Destination');
        $response->assertDontSee('Other Destination');
    }

    public function test_create_displays_form(): void
    {
        $response = $this->actingAs($this->user)->get(route('destinations.create'));

        $response->assertOk();
        $response->assertViewIs('destinations.create');
        $response->assertViewHas('availableTypes');
        $response->assertSee('Create Destination');
    }

    public function test_store_creates_destination_with_valid_data(): void
    {
        $data = [
            'name' => 'Test Webhook',
            'type' => 'webhook',
            'credentials' => [
                'auth_type' => 'bearer',
                'auth_value' => 'test-token',
                'timeout' => 30,
                'max_retries' => 3,
            ],
            'config' => [
                'url' => 'https://example.com/webhook',
                'batch_mode' => true,
            ],
        ];

        $response = $this->actingAs($this->user)->post(route('destinations.store'), $data);

        $response->assertRedirect(route('destinations.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('destinations', [
            'name' => 'Test Webhook',
            'type' => 'webhook',
            'tenant_id' => $this->tenant->id,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('destinations.store'), []);

        $response->assertSessionHasErrors(['name', 'type', 'config']);
    }

    public function test_update_modifies_destination(): void
    {
        $destination = Destination::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Old Name',
        ]);

        $data = [
            'name' => 'Updated Name',
            'type' => 'webhook',
            'credentials' => [
                'auth_type' => 'api_key',
                'auth_value' => 'new-key',
                'timeout' => 60,
                'max_retries' => 5,
            ],
            'config' => [
                'url' => 'https://new-url.com/webhook',
                'batch_mode' => false,
            ],
            'status' => 'active',
        ];

        $response = $this->actingAs($this->user)->put(route('destinations.update', $destination), $data);

        $response->assertRedirect(route('destinations.index'));
        $response->assertSessionHas('success');

        $destination->refresh();
        $this->assertEquals('Updated Name', $destination->name);
        $this->assertEquals('https://new-url.com/webhook', $destination->config['url']);
    }

    public function test_destroy_deletes_destination_without_syncs(): void
    {
        $destination = Destination::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('destinations.destroy', $destination));

        $response->assertRedirect(route('destinations.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('destinations', ['id' => $destination->id]);
    }

    public function test_test_connection_succeeds_with_valid_webhook(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['status' => 'ok'], 200),
        ]);

        $data = [
            'type' => 'webhook',
            'credentials' => [
                'auth_type' => '',
                'auth_value' => '',
                'timeout' => 30,
                'max_retries' => 3,
            ],
            'config' => [
                'url' => 'https://example.com/webhook',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('destinations.test'), $data);

        $response->assertOk();
        $response->assertJson(['success' => true]);
    }

    public function test_test_connection_fails_with_invalid_webhook(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response([], 500),
        ]);

        $data = [
            'type' => 'webhook',
            'credentials' => [
                'auth_type' => '',
                'auth_value' => '',
                'timeout' => 30,
                'max_retries' => 3,
            ],
            'config' => [
                'url' => 'https://example.com/webhook',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('destinations.test'), $data);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_requires_authentication(): void
    {
        $response = $this->get(route('destinations.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_cannot_access_other_tenant_destination(): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherDestination = Destination::factory()->create([
            'tenant_id' => $otherTenant->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('destinations.show', $otherDestination));

        $response->assertNotFound();
    }
}
