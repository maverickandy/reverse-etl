<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create Sync') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('syncs.store') }}" x-data="syncWizard()" @submit.prevent="submitForm">
                        @csrf

                        <!-- Step Indicators -->
                        <div class="mb-8">
                            <div class="flex items-center justify-between">
                                @foreach(['Model', 'Destination', 'Field Mapping', 'Schedule', 'Review'] as $i => $label)
                                    <div class="flex items-center" @if(!$loop->last) style="flex:1" @endif>
                                        <div class="flex flex-col items-center">
                                            <div :class="step > {{ $i + 1 }} ? 'bg-indigo-600 text-white' : (step === {{ $i + 1 }} ? 'border-2 border-indigo-600 text-indigo-600' : 'border-2 border-gray-300 text-gray-400')"
                                                 class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium">
                                                <template x-if="step > {{ $i + 1 }}">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                </template>
                                                <template x-if="step <= {{ $i + 1 }}">
                                                    <span>{{ $i + 1 }}</span>
                                                </template>
                                            </div>
                                            <span class="mt-1 text-xs" :class="step === {{ $i + 1 }} ? 'text-indigo-600 font-medium' : 'text-gray-500'">{{ $label }}</span>
                                        </div>
                                        @if(!$loop->last)
                                            <div class="flex-1 h-0.5 mx-2 mt-[-1rem]" :class="step > {{ $i + 1 }} ? 'bg-indigo-600' : 'bg-gray-200'"></div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Step 1: Select Model -->
                        <div x-show="step === 1" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Select a Data Model</h3>
                            <p class="text-sm text-gray-500 mb-4">Choose the SQL model that defines the data to sync.</p>

                            @if($dataModels->isEmpty())
                                <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-md">
                                    <p class="text-sm text-yellow-800">No data models found. <a href="{{ route('models.create') }}" class="underline">Create a model first</a>.</p>
                                </div>
                            @else
                                <div class="space-y-3">
                                    @foreach($dataModels as $model)
                                        <label class="block cursor-pointer">
                                            <input type="radio" name="_model_select" value="{{ $model->id }}"
                                                   x-model="modelId" @change="onModelSelect({{ $model->id }}, '{{ addslashes($model->name) }}', {{ $model->source_id }}, '{{ addslashes($model->query) }}')"
                                                   class="sr-only">
                                            <div :class="modelId == '{{ $model->id }}' ? 'border-indigo-500 bg-indigo-50' : 'border-gray-200 hover:border-gray-300'"
                                                 class="border-2 rounded-lg p-4 transition">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <div class="font-medium text-gray-900">{{ $model->name }}</div>
                                                        @if($model->source)
                                                            <div class="text-sm text-gray-500">Source: {{ $model->source->name }} ({{ strtoupper($model->source->type) }})</div>
                                                        @endif
                                                        @if($model->description)
                                                            <div class="text-sm text-gray-400 mt-1">{{ $model->description }}</div>
                                                        @endif
                                                    </div>
                                                    <div x-show="modelId == '{{ $model->id }}'" class="text-indigo-600">
                                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                <input type="hidden" name="model_id" :value="modelId">
                                @error('model_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <!-- Step 2: Select Destination -->
                        <div x-show="step === 2" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Select a Destination</h3>
                            <p class="text-sm text-gray-500 mb-4">Choose where to send your data.</p>

                            @if($destinations->isEmpty())
                                <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-md">
                                    <p class="text-sm text-yellow-800">No destinations found. <a href="{{ route('destinations.create') }}" class="underline">Create a destination first</a>.</p>
                                </div>
                            @else
                                <div class="space-y-3">
                                    @foreach($destinations as $destination)
                                        <label class="block cursor-pointer">
                                            <input type="radio" name="_dest_select" value="{{ $destination->id }}"
                                                   x-model="destinationId" @change="onDestinationSelect('{{ addslashes($destination->name) }}')"
                                                   class="sr-only">
                                            <div :class="destinationId == '{{ $destination->id }}' ? 'border-indigo-500 bg-indigo-50' : 'border-gray-200 hover:border-gray-300'"
                                                 class="border-2 rounded-lg p-4 transition">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <div class="font-medium text-gray-900">{{ $destination->name }}</div>
                                                        <div class="text-sm text-gray-500">{{ strtoupper($destination->type) }}</div>
                                                    </div>
                                                    <div x-show="destinationId == '{{ $destination->id }}'" class="text-indigo-600">
                                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                <input type="hidden" name="destination_id" :value="destinationId">
                                @error('destination_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <!-- Step 3: Field Mapping -->
                        <div x-show="step === 3" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Field Mapping</h3>
                            <p class="text-sm text-gray-500 mb-4">Map source columns to destination field names. Leave as-is to use the same name.</p>

                            <div x-show="loadingColumns" class="flex items-center text-sm text-gray-500 mb-4">
                                <svg class="animate-spin h-4 w-4 mr-2 text-indigo-600" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                Fetching columns from source...
                            </div>

                            <div x-show="columnError" class="mb-4 p-3 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-yellow-800">
                                Could not fetch columns automatically. Enter destination field names manually below.
                            </div>

                            <div x-show="!loadingColumns && sourceColumns.length > 0">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Source Column</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Destination Field</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <template x-for="col in sourceColumns" :key="col">
                                                <tr>
                                                    <td class="px-4 py-3 text-sm text-gray-900 font-mono" x-text="col"></td>
                                                    <td class="px-4 py-3">
                                                        <input type="text"
                                                               :name="'field_mappings[' + col + ']'"
                                                               x-model="fieldMappings[col]"
                                                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm font-mono">
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div x-show="!loadingColumns && sourceColumns.length === 0 && !columnError" class="text-sm text-gray-500">
                                Select a model in Step 1 to see its columns.
                            </div>
                        </div>

                        <!-- Step 4: Sync Mode & Schedule -->
                        <div x-show="step === 4" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Sync Mode & Schedule</h3>

                            <!-- Sync Mode -->
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Sync Mode</label>
                                <div class="space-y-2">
                                    <label class="flex items-start cursor-pointer">
                                        <input type="radio" name="sync_mode" value="insert" x-model="syncMode" class="mt-1 mr-3">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">Insert</div>
                                            <div class="text-xs text-gray-500">Add new records only</div>
                                        </div>
                                    </label>
                                    <label class="flex items-start cursor-pointer">
                                        <input type="radio" name="sync_mode" value="upsert" x-model="syncMode" class="mt-1 mr-3">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">Upsert</div>
                                            <div class="text-xs text-gray-500">Insert new records, update existing ones</div>
                                        </div>
                                    </label>
                                    <label class="flex items-start cursor-pointer">
                                        <input type="radio" name="sync_mode" value="update" x-model="syncMode" class="mt-1 mr-3">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">Update</div>
                                            <div class="text-xs text-gray-500">Update existing records only</div>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Schedule Type -->
                            <div class="mb-4">
                                <label for="schedule_type" class="block text-sm font-medium text-gray-700">Schedule</label>
                                <select name="schedule_type" id="schedule_type" x-model="scheduleType"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="manual">Manual (trigger only)</option>
                                    <option value="hourly">Every Hour</option>
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                </select>
                            </div>

                            <!-- Daily config -->
                            <div x-show="scheduleType === 'daily'" x-cloak class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Run at (UTC)</label>
                                <input type="time" name="schedule_config[time]" x-model="scheduleConfig.time"
                                       class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <!-- Weekly config -->
                            <div x-show="scheduleType === 'weekly'" x-cloak class="mb-4 space-y-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Day of Week</label>
                                    <select name="schedule_config[day]" x-model="scheduleConfig.day"
                                            class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="1">Monday</option>
                                        <option value="2">Tuesday</option>
                                        <option value="3">Wednesday</option>
                                        <option value="4">Thursday</option>
                                        <option value="5">Friday</option>
                                        <option value="6">Saturday</option>
                                        <option value="7">Sunday</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Run at (UTC)</label>
                                    <input type="time" name="schedule_config[time]" x-model="scheduleConfig.time"
                                           class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            </div>
                        </div>

                        <!-- Step 5: Name & Review -->
                        <div x-show="step === 5" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Name & Review</h3>

                            <div class="mb-6">
                                <label for="name" class="block text-sm font-medium text-gray-700">Sync Name</label>
                                <input type="text" name="name" id="name" x-model="syncName" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('name')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="bg-gray-50 rounded-lg p-4 space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Model</span>
                                    <span class="font-medium text-gray-900" x-text="selectedModelName || '—'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Destination</span>
                                    <span class="font-medium text-gray-900" x-text="selectedDestName || '—'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Fields mapped</span>
                                    <span class="font-medium text-gray-900" x-text="sourceColumns.length + ' columns'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Sync mode</span>
                                    <span class="font-medium text-gray-900" x-text="syncMode"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Schedule</span>
                                    <span class="font-medium text-gray-900" x-text="scheduleType"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Navigation Buttons -->
                        <div class="mt-8 flex items-center justify-between">
                            <button type="button" @click="prevStep()" x-show="step > 1"
                                    class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                                ← Back
                            </button>
                            <div x-show="step <= 1"></div>

                            <div class="flex items-center space-x-3">
                                <a href="{{ route('syncs.index') }}" class="text-gray-600 hover:text-gray-900 text-sm">Cancel</a>

                                <button type="button" @click="nextStep()" x-show="step < 5"
                                        :disabled="!canProceed()"
                                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50">
                                    Next →
                                </button>

                                <button type="submit" x-show="step === 5"
                                        :disabled="!syncName.trim()"
                                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50">
                                    Create Sync
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function syncWizard() {
            return {
                step: 1,
                modelId: '',
                selectedModelName: '',
                selectedModelSourceId: null,
                selectedModelQuery: '',
                destinationId: '',
                selectedDestName: '',
                sourceColumns: [],
                fieldMappings: {},
                loadingColumns: false,
                columnError: false,
                syncMode: 'insert',
                scheduleType: 'manual',
                scheduleConfig: { time: '00:00', day: '1' },
                syncName: '',

                nextStep() {
                    if (this.step === 2 && this.destinationId && this.sourceColumns.length === 0 && !this.loadingColumns) {
                        this.fetchColumns();
                    }
                    this.step++;
                },

                prevStep() {
                    this.step--;
                },

                canProceed() {
                    if (this.step === 1) return this.modelId !== '';
                    if (this.step === 2) return this.destinationId !== '';
                    return true;
                },

                onModelSelect(id, name, sourceId, query) {
                    this.modelId = id;
                    this.selectedModelName = name;
                    this.selectedModelSourceId = sourceId;
                    this.selectedModelQuery = query;
                    this.syncName = name;
                    // Reset columns when model changes
                    this.sourceColumns = [];
                    this.fieldMappings = {};
                    this.columnError = false;
                },

                onDestinationSelect(name) {
                    this.selectedDestName = name;
                    if (this.selectedModelName) {
                        this.syncName = this.selectedModelName + ' → ' + name;
                    }
                },

                fetchColumns() {
                    if (!this.selectedModelSourceId || !this.selectedModelQuery) return;
                    this.loadingColumns = true;
                    this.columnError = false;

                    fetch('{{ route('models.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            source_id: this.selectedModelSourceId,
                            query: this.selectedModelQuery
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        this.loadingColumns = false;
                        if (data.success && data.columns.length > 0) {
                            this.sourceColumns = data.columns;
                            data.columns.forEach(col => { this.fieldMappings[col] = col; });
                        } else {
                            this.columnError = true;
                        }
                    })
                    .catch(() => {
                        this.loadingColumns = false;
                        this.columnError = true;
                    });
                },

                submitForm(e) {
                    e.target.submit();
                }
            }
        }
    </script>
    @endpush

    <style>[x-cloak] { display: none !important; }</style>
</x-app-layout>
