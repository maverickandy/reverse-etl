<x-app-layout>
    <!-- Dashboard Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
                <p class="mt-1 text-gray-600">Welcome, Let's dive into your data syncing journey.</p>
            </div>
            <a href="{{ route('sources.create') }}"
               class="inline-flex items-center px-6 py-3 bg-teal-600 hover:bg-teal-700 text-white font-medium rounded-lg shadow-sm transition">
                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                Create Source
            </a>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="bg-white/90 backdrop-blur rounded-2xl shadow-sm p-6 mb-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Performance Overview</h2>
                <p class="text-sm text-gray-500">{{ now()->format('d M, Y') }}</p>
            </div>
            <div class="flex items-center space-x-2">
                <button class="px-3 py-1 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">
                    <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h9m5-4v12m0 0l-4-4m4 4l4-4" />
                    </svg>
                    Sort
                </button>
                <button class="px-3 py-1 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">
                    <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filter
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <!-- Sources Card -->
            <div class="border-r border-gray-100 last:border-r-0">
                <div class="text-sm text-gray-500 mb-2">Sources</div>
                <div class="flex items-baseline space-x-2">
                    <div class="text-3xl font-bold text-gray-900">{{ \App\Models\Source::count() }}</div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                        <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                        Active
                    </span>
                </div>
            </div>

            <!-- Destinations Card -->
            <div class="border-r border-gray-100 last:border-r-0">
                <div class="text-sm text-gray-500 mb-2">Destinations</div>
                <div class="flex items-baseline space-x-2">
                    <div class="text-3xl font-bold text-gray-900">{{ \App\Models\Destination::count() }}</div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                        <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                        Ready
                    </span>
                </div>
            </div>

            <!-- Models Card -->
            <div class="border-r border-gray-100 last:border-r-0">
                <div class="text-sm text-gray-500 mb-2">Data Models</div>
                <div class="flex items-baseline space-x-2">
                    <div class="text-3xl font-bold text-gray-900">{{ \App\Models\DataModel::count() }}</div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                        <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                        Configured
                    </span>
                </div>
            </div>

            <!-- Syncs Card -->
            <div>
                <div class="text-sm text-gray-500 mb-2">Syncs</div>
                <div class="flex items-baseline space-x-2">
                    <div class="text-3xl font-bold text-gray-900">{{ $syncCount }}</div>
                    @if($activeSyncs > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                            {{ $activeSyncs }} active
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">
                            None active
                        </span>
                    @endif
                </div>
                @if($pausedSyncs > 0)
                    <div class="text-xs text-yellow-600 mt-1">{{ $pausedSyncs }} paused</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Column - Activity & Quick Actions -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Quick Actions -->
            <div class="bg-white/90 backdrop-blur rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-gray-900">Quick Actions</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <a href="{{ route('sources.create') }}"
                       class="group relative rounded-xl border-2 border-dashed border-gray-300 p-6 hover:border-teal-500 hover:bg-teal-50/50 transition">
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0 w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition">
                                <svg class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Add Source</h3>
                                <p class="text-sm text-gray-600">Connect your data warehouse or database</p>
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('destinations.create') }}"
                       class="group relative rounded-xl border-2 border-dashed border-gray-300 p-6 hover:border-purple-500 hover:bg-purple-50/50 transition">
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0 w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center group-hover:bg-purple-200 transition">
                                <svg class="w-6 h-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Add Destination</h3>
                                <p class="text-sm text-gray-600">Connect to your business tools and apps</p>
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('models.create') }}"
                       class="group relative rounded-xl border-2 border-dashed border-gray-300 p-6 hover:border-green-500 hover:bg-green-50/50 transition">
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0 w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200 transition">
                                <svg class="w-6 h-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Create Model</h3>
                                <p class="text-sm text-gray-600">Define your data model with SQL</p>
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('syncs.create') }}"
                       class="group relative rounded-xl border-2 border-dashed border-gray-300 p-6 hover:border-teal-500 hover:bg-teal-50/50 transition">
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0 w-12 h-12 bg-teal-100 rounded-lg flex items-center justify-center group-hover:bg-teal-200 transition">
                                <svg class="w-6 h-6 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Create Sync</h3>
                                <p class="text-sm text-gray-600">Connect a model to a destination</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Recent Sync Runs -->
            <div class="bg-white/90 backdrop-blur rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold text-gray-900">Recent Runs</h2>
                    <a href="{{ route('syncs.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">View all syncs →</a>
                </div>

                @if($recentRuns->isNotEmpty())
                    <div class="space-y-3">
                        @foreach($recentRuns as $run)
                            @php
                                $runColor = match($run->status) {
                                    'completed' => 'bg-green-100 text-green-800',
                                    'failed'    => 'bg-red-100 text-red-800',
                                    'running'   => 'bg-yellow-100 text-yellow-800',
                                    default     => 'bg-gray-100 text-gray-800',
                                };
                            @endphp
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div class="flex items-center space-x-3">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $runColor }}">
                                        {{ ucfirst($run->status) }}
                                    </span>
                                    <span class="text-sm font-medium text-gray-900">{{ $run->sync->name ?? 'Unknown Sync' }}</span>
                                </div>
                                <div class="flex items-center space-x-3 text-xs text-gray-500">
                                    @if($run->records_loaded !== null)
                                        <span>{{ number_format($run->records_loaded) }} records</span>
                                    @endif
                                    <span>{{ $run->created_at->diffForHumans() }}</span>
                                    <a href="{{ route('sync-runs.show', $run) }}" class="text-indigo-600 hover:text-indigo-900">Logs</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if($successRate !== null)
                        <div class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between text-sm">
                            <span class="text-gray-500">7-day success rate</span>
                            <span class="font-semibold {{ $successRate >= 90 ? 'text-green-600' : ($successRate >= 70 ? 'text-yellow-600' : 'text-red-600') }}">
                                {{ $successRate }}%
                            </span>
                        </div>
                    @endif
                @else
                    <div class="space-y-3">
                        <div class="flex items-start space-x-3 p-4 bg-blue-50 rounded-lg">
                            <div class="flex-shrink-0 w-6 h-6 bg-blue-500 rounded-full flex items-center justify-center text-white text-xs font-bold">1</div>
                            <div>
                                <h3 class="font-medium text-gray-900">Connect a data source</h3>
                                <p class="text-sm text-gray-600 mt-1">Start by connecting your PostgreSQL database</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3 p-4 bg-purple-50 rounded-lg">
                            <div class="flex-shrink-0 w-6 h-6 bg-purple-500 rounded-full flex items-center justify-center text-white text-xs font-bold">2</div>
                            <div>
                                <h3 class="font-medium text-gray-900">Create a data model</h3>
                                <p class="text-sm text-gray-600 mt-1">Write SQL to define the data you want to sync</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3 p-4 bg-teal-50 rounded-lg">
                            <div class="flex-shrink-0 w-6 h-6 bg-teal-500 rounded-full flex items-center justify-center text-white text-xs font-bold">3</div>
                            <div>
                                <h3 class="font-medium text-gray-900">Create a sync</h3>
                                <p class="text-sm text-gray-600 mt-1">Connect your model to a destination and run it</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Column - Resources -->
        <div class="space-y-8">
            <!-- Resources Card -->
            <div class="bg-white/90 backdrop-blur rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Resources</h2>
                <div class="space-y-3">
                    <a href="{{ route('sources.index') }}" class="block p-3 rounded-lg hover:bg-gray-50 transition">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">Sources</div>
                                    <div class="text-sm text-gray-500">{{ \App\Models\Source::count() }} configured</div>
                                </div>
                            </div>
                            <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </a>

                    <a href="{{ route('destinations.index') }}" class="block p-3 rounded-lg hover:bg-gray-50 transition">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">Destinations</div>
                                    <div class="text-sm text-gray-500">{{ \App\Models\Destination::count() }} connected</div>
                                </div>
                            </div>
                            <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </a>

                    <a href="{{ route('models.index') }}" class="block p-3 rounded-lg hover:bg-gray-50 transition">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">Data Models</div>
                                    <div class="text-sm text-gray-500">{{ \App\Models\DataModel::count() }} defined</div>
                                </div>
                            </div>
                            <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Help Card -->
            <div class="bg-gradient-to-br from-teal-500 to-green-600 rounded-2xl shadow-sm p-6 text-white">
                <h3 class="text-lg font-semibold mb-2">Need Help?</h3>
                <p class="text-sm text-teal-50 mb-4">Check out our documentation and guides to get the most out of Reverse ETL.</p>
                <button class="w-full px-4 py-2 bg-white text-teal-600 font-medium rounded-lg hover:bg-teal-50 transition">
                    View Documentation
                </button>
            </div>
        </div>
    </div>
</x-app-layout>
