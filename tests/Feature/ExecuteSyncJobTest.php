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
use App\Notifications\SyncFailedNotification;
use App\Services\Connectors\ConnectorFactory;
use App\Services\Connectors\Contracts\DestinationConnector;
use App\Services\Connectors\Contracts\SourceConnector;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExecuteSyncJobTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $user;
    protected Sync $sync;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant      = Tenant::factory()->create();
        $this->user        = User::factory()->create(['tenant_id' => $this->tenant->id]);
        $source            = Source::factory()->create(['tenant_id' => $this->tenant->id]);
        $dataModel         = DataModel::factory()->create([
            'tenant_id' => $this->tenant->id,
            'source_id' => $source->id,
            'query'     => 'SELECT id, name FROM users',
        ]);
        $destination       = Destination::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->sync = Sync::factory()->create([
            'tenant_id'      => $this->tenant->id,
            'model_id'       => $dataModel->id,
            'destination_id' => $destination->id,
            'field_mappings' => ['id' => 'id', 'name' => 'full_name'],
            'sync_mode'      => 'insert',
            'status'         => 'active',
        ]);
    }

    private function mockFactory(array $rows, array $loadResult = ['success' => 2, 'failed' => 0, 'errors' => []]): ConnectorFactory
    {
        $mockSource = $this->createMock(SourceConnector::class);
        $mockSource->method('extractData')->willReturnCallback(function () use ($rows) {
            yield $rows;
        });

        $mockDest = $this->createMock(DestinationConnector::class);
        $mockDest->method('loadData')->willReturn($loadResult);

        $mockFactory = $this->createMock(ConnectorFactory::class);
        $mockFactory->method('makeSource')->willReturn($mockSource);
        $mockFactory->method('makeDestination')->willReturn($mockDest);

        $this->app->instance(ConnectorFactory::class, $mockFactory);

        return $mockFactory;
    }

    public function test_job_creates_completed_sync_run(): void
    {
        $this->mockFactory([
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ]);

        ExecuteSyncJob::dispatchSync($this->sync->id);

        $this->assertDatabaseHas('sync_runs', [
            'sync_id' => $this->sync->id,
            'status'  => 'completed',
        ]);
    }

    public function test_job_records_extracted_and_loaded_counts(): void
    {
        $this->mockFactory(
            [['id' => 1, 'name' => 'Alice'], ['id' => 2, 'name' => 'Bob']],
            ['success' => 2, 'failed' => 0, 'errors' => []]
        );

        ExecuteSyncJob::dispatchSync($this->sync->id);

        $run = SyncRun::where('sync_id', $this->sync->id)->first();
        $this->assertEquals(2, $run->records_extracted);
        $this->assertEquals(2, $run->records_loaded);
        $this->assertEquals(0, $run->records_failed);
    }

    public function test_job_applies_field_mappings(): void
    {
        $capturedData = null;

        $mockSource = $this->createMock(SourceConnector::class);
        $mockSource->method('extractData')->willReturnCallback(function () {
            yield [['id' => 1, 'name' => 'Alice']];
        });

        $mockDest = $this->createMock(DestinationConnector::class);
        $mockDest->method('loadData')->willReturnCallback(function ($creds, $config, $data, $mode) use (&$capturedData) {
            $capturedData = $data;
            return ['success' => 1, 'failed' => 0, 'errors' => []];
        });

        $mockFactory = $this->createMock(ConnectorFactory::class);
        $mockFactory->method('makeSource')->willReturn($mockSource);
        $mockFactory->method('makeDestination')->willReturn($mockDest);
        $this->app->instance(ConnectorFactory::class, $mockFactory);

        ExecuteSyncJob::dispatchSync($this->sync->id);

        $this->assertNotNull($capturedData);
        $this->assertArrayHasKey('full_name', $capturedData[0]); // 'name' mapped to 'full_name'
        $this->assertArrayNotHasKey('name', $capturedData[0]);   // original key gone
    }

    public function test_job_marks_failed_on_source_exception(): void
    {
        $mockSource = $this->createMock(SourceConnector::class);
        $mockSource->method('extractData')->willThrowException(new Exception('Connection refused'));

        $mockDest    = $this->createMock(DestinationConnector::class);
        $mockFactory = $this->createMock(ConnectorFactory::class);
        $mockFactory->method('makeSource')->willReturn($mockSource);
        $mockFactory->method('makeDestination')->willReturn($mockDest);
        $this->app->instance(ConnectorFactory::class, $mockFactory);

        ExecuteSyncJob::dispatchSync($this->sync->id);

        $this->assertDatabaseHas('sync_runs', [
            'sync_id' => $this->sync->id,
            'status'  => 'failed',
        ]);

        $run = SyncRun::where('sync_id', $this->sync->id)->first();
        $this->assertStringContainsString('Connection refused', $run->error_message);
    }

    public function test_job_sends_notification_on_failure(): void
    {
        Notification::fake();

        $mockSource = $this->createMock(SourceConnector::class);
        $mockSource->method('extractData')->willThrowException(new Exception('Source error'));

        $mockDest    = $this->createMock(DestinationConnector::class);
        $mockFactory = $this->createMock(ConnectorFactory::class);
        $mockFactory->method('makeSource')->willReturn($mockSource);
        $mockFactory->method('makeDestination')->willReturn($mockDest);
        $this->app->instance(ConnectorFactory::class, $mockFactory);

        ExecuteSyncJob::dispatchSync($this->sync->id);

        Notification::assertSentTo($this->user, SyncFailedNotification::class);
    }

    public function test_job_updates_sync_last_run_at_on_success(): void
    {
        $this->mockFactory([['id' => 1, 'name' => 'Alice']]);

        ExecuteSyncJob::dispatchSync($this->sync->id);

        $this->assertNotNull($this->sync->fresh()->last_run_at);
    }

    public function test_job_creates_sync_log_entries(): void
    {
        $this->mockFactory([['id' => 1, 'name' => 'Alice']]);

        ExecuteSyncJob::dispatchSync($this->sync->id);

        $run = SyncRun::where('sync_id', $this->sync->id)->first();
        $this->assertGreaterThan(0, $run->logs()->count());
    }
}
