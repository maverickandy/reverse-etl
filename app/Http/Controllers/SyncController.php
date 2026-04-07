<?php

namespace App\Http\Controllers;

use App\Jobs\ExecuteSyncJob;
use App\Models\DataModel;
use App\Models\Destination;
use App\Models\Sync;
use App\Models\SyncRun;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SyncController extends Controller
{
    public function index(): View
    {
        $syncs = Sync::with([
            'dataModel.source',
            'destination',
            'syncRuns' => fn ($q) => $q->latest()->limit(1),
        ])
            ->latest()
            ->paginate(15);

        return view('syncs.index', compact('syncs'));
    }

    public function create(): View
    {
        $dataModels   = DataModel::with('source')->orderBy('name')->get();
        $destinations = Destination::where('status', 'active')->orderBy('name')->get();

        return view('syncs.create', compact('dataModels', 'destinations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'model_id'        => 'required|exists:models,id',
            'destination_id'  => 'required|exists:destinations,id',
            'sync_mode'       => 'required|string|in:insert,upsert,update',
            'schedule_type'   => 'required|string|in:manual,hourly,daily,weekly',
            'schedule_config' => 'nullable|array',
            'field_mappings'  => 'nullable|array',
        ]);

        try {
            $sync = new Sync($validated);
            $sync->status     = 'active';
            $sync->next_run_at = $sync->calculateNextRunAt(
                $validated['schedule_type'],
                $validated['schedule_config'] ?? []
            );
            $sync->save();

            return redirect()
                ->route('syncs.show', $sync)
                ->with('success', 'Sync created successfully!');
        } catch (Exception $e) {
            Log::error('Failed to create sync', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to create sync. Please try again.');
        }
    }

    public function show(Sync $sync): View
    {
        $sync->load(['dataModel.source', 'destination']);

        $syncRuns = SyncRun::where('sync_id', $sync->id)
            ->latest()
            ->paginate(25);

        return view('syncs.show', compact('sync', 'syncRuns'));
    }

    public function edit(Sync $sync): View
    {
        $sync->load(['dataModel.source']);
        $dataModels   = DataModel::with('source')->orderBy('name')->get();
        $destinations = Destination::where('status', 'active')->orderBy('name')->get();

        return view('syncs.edit', compact('sync', 'dataModels', 'destinations'));
    }

    public function update(Request $request, Sync $sync): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'model_id'        => 'required|exists:models,id',
            'destination_id'  => 'required|exists:destinations,id',
            'sync_mode'       => 'required|string|in:insert,upsert,update',
            'schedule_type'   => 'required|string|in:manual,hourly,daily,weekly',
            'schedule_config' => 'nullable|array',
            'field_mappings'  => 'nullable|array',
            'status'          => 'sometimes|string|in:active,paused,inactive',
        ]);

        try {
            $validated['next_run_at'] = $sync->calculateNextRunAt(
                $validated['schedule_type'],
                $validated['schedule_config'] ?? []
            );

            $sync->update($validated);

            return redirect()
                ->route('syncs.show', $sync)
                ->with('success', 'Sync updated successfully!');
        } catch (Exception $e) {
            Log::error('Failed to update sync', ['sync_id' => $sync->id, 'error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to update sync. Please try again.');
        }
    }

    public function destroy(Sync $sync): RedirectResponse
    {
        $runningCount = $sync->syncRuns()->where('status', 'running')->count();

        if ($runningCount > 0) {
            return back()->with('error', 'Cannot delete a sync that is currently running.');
        }

        $sync->delete();

        return redirect()
            ->route('syncs.index')
            ->with('success', 'Sync deleted successfully!');
    }

    public function trigger(Sync $sync): RedirectResponse
    {
        if ($sync->status === 'paused') {
            return back()->with('error', 'Cannot trigger a paused sync. Resume it first.');
        }

        $alreadyQueued = $sync->syncRuns()
            ->whereIn('status', ['queued', 'running'])
            ->exists();

        if ($alreadyQueued) {
            return back()->with('error', 'This sync is already queued or running.');
        }

        ExecuteSyncJob::dispatch($sync->id);

        return back()->with('success', 'Sync triggered! Check the run history below for progress.');
    }

    public function pause(Sync $sync): RedirectResponse
    {
        $sync->update(['status' => 'paused']);

        return back()->with('success', 'Sync paused.');
    }

    public function resume(Sync $sync): RedirectResponse
    {
        $nextRunAt = $sync->calculateNextRunAt(
            $sync->schedule_type,
            $sync->schedule_config ?? []
        );

        $sync->update([
            'status'      => 'active',
            'next_run_at' => $nextRunAt,
        ]);

        return back()->with('success', 'Sync resumed.');
    }
}
