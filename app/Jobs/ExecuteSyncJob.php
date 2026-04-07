<?php

namespace App\Jobs;

use App\Models\Sync;
use App\Models\SyncLog;
use App\Models\SyncRun;
use App\Models\User;
use App\Notifications\SyncFailedNotification;
use App\Services\Connectors\ConnectorFactory;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExecuteSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600;

    public function __construct(public readonly int $syncId) {}

    public function handle(ConnectorFactory $factory): void
    {
        $sync = Sync::with(['dataModel.source', 'destination'])->findOrFail($this->syncId);

        $syncRun = SyncRun::create([
            'tenant_id'  => $sync->tenant_id,
            'sync_id'    => $sync->id,
            'status'     => 'queued',
            'started_at' => now(),
        ]);

        try {
            $syncRun->update(['status' => 'running']);
            $this->log($syncRun, 'info', 'Sync started', ['sync_name' => $sync->name]);

            $dataModel   = $sync->dataModel;
            $source      = $dataModel->source;
            $destination = $sync->destination;

            $sourceConnector = $factory->makeSource($source->type);
            $destConnector   = $factory->makeDestination($destination->type);

            $fieldMappings  = $sync->field_mappings ?? [];
            $totalExtracted = 0;
            $totalLoaded    = 0;
            $totalFailed    = 0;

            foreach ($sourceConnector->extractData($source->credentials, $dataModel->query) as $batch) {
                $totalExtracted += count($batch);

                $mappedBatch = $this->applyFieldMappings($batch, $fieldMappings);

                $result = $destConnector->loadData(
                    $destination->credentials,
                    $destination->config,
                    $mappedBatch,
                    $sync->sync_mode
                );

                $totalLoaded += $result['success'];
                $totalFailed += $result['failed'];

                $this->log($syncRun, 'info', 'Batch processed', [
                    'extracted' => count($batch),
                    'loaded'    => $result['success'],
                    'failed'    => $result['failed'],
                ]);
            }

            $duration = max(0, (int) now()->diffInSeconds($syncRun->started_at));

            $syncRun->update([
                'status'            => 'completed',
                'records_extracted' => $totalExtracted,
                'records_loaded'    => $totalLoaded,
                'records_failed'    => $totalFailed,
                'completed_at'      => now(),
                'duration_seconds'  => $duration,
            ]);

            $sync->update(['last_run_at' => now()]);

            $this->log($syncRun, 'info', 'Sync completed successfully', [
                'extracted' => $totalExtracted,
                'loaded'    => $totalLoaded,
                'failed'    => $totalFailed,
                'duration'  => $duration,
            ]);

        } catch (Exception $e) {
            Log::error('ExecuteSyncJob failed', [
                'sync_id'     => $sync->id,
                'sync_run_id' => $syncRun->id,
                'error'       => $e->getMessage(),
            ]);

            $syncRun->update([
                'status'           => 'failed',
                'error_message'    => $e->getMessage(),
                'completed_at'     => now(),
                'duration_seconds' => max(0, (int) now()->diffInSeconds($syncRun->started_at)),
            ]);

            $this->log($syncRun, 'error', 'Sync failed: ' . $e->getMessage());

            $users = User::where('tenant_id', $sync->tenant_id)->get();
            foreach ($users as $user) {
                $user->notify(new SyncFailedNotification($syncRun));
            }
        }
    }

    protected function applyFieldMappings(array $batch, array $mappings): array
    {
        if (empty($mappings)) {
            return $batch;
        }

        return array_map(function (array $row) use ($mappings): array {
            $mapped = [];
            foreach ($row as $sourceCol => $value) {
                $destField         = $mappings[$sourceCol] ?? $sourceCol;
                $mapped[$destField] = $value;
            }
            return $mapped;
        }, $batch);
    }

    protected function log(SyncRun $syncRun, string $level, string $message, array $context = []): void
    {
        SyncLog::create([
            'tenant_id'   => $syncRun->tenant_id,
            'sync_run_id' => $syncRun->id,
            'level'       => $level,
            'message'     => $message,
            'context'     => $context,
            'created_at'  => now(),
        ]);
    }
}
