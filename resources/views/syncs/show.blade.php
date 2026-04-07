<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $sync->name }}</h2>
                @php
                    $statusColor = match($sync->status) {
                        'active'   => 'bg-green-100 text-green-800',
                        'paused'   => 'bg-yellow-100 text-yellow-800',
                        default    => 'bg-gray-100 text-gray-800',
                    };
                @endphp
                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $statusColor }}">{{ ucfirst($sync->status) }}</span>
            </div>
            <div class="flex items-center space-x-2">
                <!-- Trigger -->
                <form method="POST" action="{{ route('syncs.trigger', $sync) }}" class="inline-block">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                        ▶ Trigger Now
                    </button>
                </form>
                <!-- Pause / Resume -->
                @if($sync->status === 'paused')
                    <form method="POST" action="{{ route('syncs.resume', $sync) }}" class="inline-block">
                        @csrf @method('PATCH')
                        <button type="submit" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                            Resume
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('syncs.pause', $sync) }}" class="inline-block">
                        @csrf @method('PATCH')
                        <button type="submit" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                            Pause
                        </button>
                    </form>
                @endif
                <a href="{{ route('syncs.edit', $sync) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                    Edit
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <h1 class="text-2xl font-bold text-gray-900">{{ $sync->name }}</h1>

            @if (session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            <!-- Details Card -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Sync Details</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Data Model</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $sync->dataModel->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Source</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $sync->dataModel?->source?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Destination</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $sync->destination->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Sync Mode</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ ucfirst($sync->sync_mode) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Schedule</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ ucfirst($sync->schedule_type) }}
                                @if($sync->schedule_type === 'daily')
                                    at {{ $sync->schedule_config['time'] ?? '00:00' }} UTC
                                @elseif($sync->schedule_type === 'weekly')
                                    @php $days = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday']; @endphp
                                    on {{ $days[$sync->schedule_config['day'] ?? 1] ?? '' }} at {{ $sync->schedule_config['time'] ?? '00:00' }} UTC
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Next Run</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $sync->next_run_at ? $sync->next_run_at->diffForHumans() : 'Manual only' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Last Run</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $sync->last_run_at ? $sync->last_run_at->diffForHumans() : 'Never' }}</dd>
                        </div>
                        @if($sync->field_mappings && count($sync->field_mappings) > 0)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Fields Mapped</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ count($sync->field_mappings) }} columns</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>

            <!-- Run History -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Run History</h3>
                </div>

                @if($syncRuns->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Started</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Duration</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Extracted</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loaded</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Failed</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Error</th>
                                    <th class="relative px-6 py-3"><span class="sr-only">Logs</span></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($syncRuns as $run)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @php
                                                $runColor = match($run->status) {
                                                    'completed' => 'bg-green-100 text-green-800',
                                                    'failed'    => 'bg-red-100 text-red-800',
                                                    'running'   => 'bg-yellow-100 text-yellow-800',
                                                    default     => 'bg-gray-100 text-gray-800',
                                                };
                                            @endphp
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $runColor }}">
                                                {{ ucfirst($run->status) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $run->started_at?->format('M j, H:i') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $run->duration_seconds ? $run->duration_seconds . 's' : '—' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $run->records_extracted ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $run->records_loaded ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm {{ $run->records_failed > 0 ? 'text-red-600 font-medium' : 'text-gray-500' }}">
                                            {{ $run->records_failed ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500 max-w-xs" x-data="{ expanded: false }">
                                            @if($run->error_message)
                                                <span x-show="!expanded">{{ Str::limit($run->error_message, 60) }}</span>
                                                <span x-show="expanded" x-cloak>{{ $run->error_message }}</span>
                                                @if(strlen($run->error_message) > 60)
                                                    <button @click="expanded = !expanded" class="text-indigo-600 text-xs ml-1">
                                                        <span x-show="!expanded">more</span>
                                                        <span x-show="expanded" x-cloak>less</span>
                                                    </button>
                                                @endif
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="{{ route('sync-runs.show', $run) }}" class="text-indigo-600 hover:text-indigo-900">Logs</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $syncRuns->links() }}
                    </div>
                @else
                    <div class="p-6 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No runs yet</h3>
                        <p class="mt-1 text-sm text-gray-500">Trigger this sync to see run history here.</p>
                    </div>
                @endif
            </div>

            <!-- Back link -->
            <div>
                <a href="{{ route('syncs.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Back to Syncs</a>
            </div>
        </div>
    </div>

    <style>[x-cloak] { display: none !important; }</style>
</x-app-layout>
