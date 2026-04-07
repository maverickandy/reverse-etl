<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $syncCount    = \App\Models\Sync::count();
    $activeSyncs  = \App\Models\Sync::where('status', 'active')->count();
    $pausedSyncs  = \App\Models\Sync::where('status', 'paused')->count();
    $todayLoaded  = \App\Models\SyncRun::where('status', 'completed')
                        ->whereDate('completed_at', today())
                        ->sum('records_loaded');
    $recentRuns   = \App\Models\SyncRun::with('sync')
                        ->latest()
                        ->limit(5)
                        ->get();
    $weekRuns     = \App\Models\SyncRun::where('created_at', '>=', now()->subDays(7))
                        ->whereIn('status', ['completed', 'failed'])
                        ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successes")
                        ->first();
    $successRate  = $weekRuns && $weekRuns->total > 0
                        ? round(($weekRuns->successes / $weekRuns->total) * 100)
                        : null;

    return view('dashboard', compact(
        'syncCount', 'activeSyncs', 'pausedSyncs',
        'todayLoaded', 'recentRuns', 'successRate'
    ));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Source Management
    Route::resource('sources', \App\Http\Controllers\SourceController::class);
    Route::post('sources/test', [\App\Http\Controllers\SourceController::class, 'test'])->name('sources.test');

    // Destination Management
    Route::resource('destinations', \App\Http\Controllers\DestinationController::class);
    Route::post('destinations/test', [\App\Http\Controllers\DestinationController::class, 'test'])->name('destinations.test');

    // Data Model Management
    Route::resource('models', \App\Http\Controllers\DataModelController::class);
    Route::post('models/preview', [\App\Http\Controllers\DataModelController::class, 'preview'])->name('models.preview');

    // Sync Management
    Route::resource('syncs', \App\Http\Controllers\SyncController::class);
    Route::post('syncs/{sync}/trigger', [\App\Http\Controllers\SyncController::class, 'trigger'])->name('syncs.trigger');
    Route::patch('syncs/{sync}/pause',  [\App\Http\Controllers\SyncController::class, 'pause'])->name('syncs.pause');
    Route::patch('syncs/{sync}/resume', [\App\Http\Controllers\SyncController::class, 'resume'])->name('syncs.resume');

    // Sync Run Detail
    Route::get('sync-runs/{syncRun}', [\App\Http\Controllers\SyncRunController::class, 'show'])->name('sync-runs.show');
});

require __DIR__.'/auth.php';
