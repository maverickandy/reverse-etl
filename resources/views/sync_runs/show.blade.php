<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Run #{{ $syncRun->id }}
                    @if($syncRun->sync)
                        <span class="text-gray-400 font-normal">— {{ $syncRun->sync->name }}</span>
                    @endif
                </h2>
                @php
                    $runColor = match($syncRun->status) {
                        'completed' => 'bg-green-100 text-green-800',
                        'failed'    => 'bg-red-100 text-red-800',
                        'running'   => 'bg-yellow-100 text-yellow-800',
                        default     => 'bg-gray-100 text-gray-800',
                    };
                @endphp
                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $runColor }}">{{ ucfirst($syncRun->status) }}</span>
            </div>
            @if($syncRun->sync)
                <a href="{{ route('syncs.show', $syncRun->sync_id) }}" class="text-sm text-indigo-600 hover:text-indigo-900">← Back to Sync</a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Details Card -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Run Details</h3>
                    <dl class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Started At</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $syncRun->started_at?->format('Y-m-d H:i:s') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Completed At</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $syncRun->completed_at?->format('Y-m-d H:i:s') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Duration</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $syncRun->duration_seconds ? $syncRun->duration_seconds . 's' : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Records Extracted</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $syncRun->records_extracted ?? 0 }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Records Loaded</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $syncRun->records_loaded ?? 0 }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Records Failed</dt>
                            <dd class="mt-1 text-sm {{ ($syncRun->records_failed ?? 0) > 0 ? 'text-red-600 font-medium' : 'text-gray-900' }}">{{ $syncRun->records_failed ?? 0 }}</dd>
                        </div>
                    </dl>

                    @if($syncRun->error_message)
                        <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-md">
                            <h4 class="text-sm font-medium text-red-800 mb-1">Error</h4>
                            <p class="text-sm text-red-700 font-mono whitespace-pre-wrap">{{ $syncRun->error_message }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Log Entries -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Log Entries</h3>
                </div>

                @if($syncRun->logs->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase w-24">Level</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Context</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase w-40">Time</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($syncRun->logs as $log)
                                    <tr>
                                        <td class="px-6 py-3 whitespace-nowrap">
                                            @php
                                                $levelColor = match($log->level) {
                                                    'error'   => 'bg-red-100 text-red-800',
                                                    'warning' => 'bg-yellow-100 text-yellow-800',
                                                    default   => 'bg-blue-100 text-blue-800',
                                                };
                                            @endphp
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $levelColor }}">
                                                {{ strtoupper($log->level) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-3 text-sm text-gray-900">{{ $log->message }}</td>
                                        <td class="px-6 py-3 text-xs text-gray-500 font-mono max-w-sm">
                                            @if($log->context && count($log->context) > 0)
                                                <pre class="whitespace-pre-wrap">{{ json_encode($log->context, JSON_PRETTY_PRINT) }}</pre>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-6 py-3 whitespace-nowrap text-xs text-gray-500">
                                            {{ $log->created_at?->format('H:i:s') ?? '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-6 text-center text-sm text-gray-500">
                        No log entries for this run.
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
