<?php

use App\Jobs\ExecuteSyncJob;
use App\Models\Sync;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    Sync::where('status', 'active')
        ->whereNotNull('next_run_at')
        ->where('next_run_at', '<=', now())
        ->each(function (Sync $sync) {
            $alreadyQueued = $sync->syncRuns()
                ->whereIn('status', ['queued', 'running'])
                ->exists();

            if ($alreadyQueued) {
                return;
            }

            ExecuteSyncJob::dispatch($sync->id);

            $sync->update([
                'next_run_at' => $sync->calculateNextRunAt(
                    $sync->schedule_type,
                    $sync->schedule_config ?? []
                ),
            ]);
        });
})->everyMinute()->name('dispatch-due-syncs')->withoutOverlapping();
