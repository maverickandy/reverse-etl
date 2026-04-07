<?php

namespace App\Http\Controllers;

use App\Models\SyncRun;
use Illuminate\View\View;

class SyncRunController extends Controller
{
    public function show(SyncRun $syncRun): View
    {
        $syncRun->load(['sync', 'logs']);

        return view('sync_runs.show', compact('syncRun'));
    }
}
