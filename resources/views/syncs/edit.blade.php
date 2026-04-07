<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Sync: {{ $sync->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('syncs.update', $sync) }}">
                        @csrf
                        @method('PUT')

                        <!-- Name -->
                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700">Sync Name</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $sync->name) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <!-- Model -->
                        <div class="mb-4">
                            <label for="model_id" class="block text-sm font-medium text-gray-700">Data Model</label>
                            <select name="model_id" id="model_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Select a model...</option>
                                @foreach($dataModels as $model)
                                    <option value="{{ $model->id }}" {{ old('model_id', $sync->model_id) == $model->id ? 'selected' : '' }}>
                                        {{ $model->name }} ({{ $model->source->name ?? 'unknown source' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('model_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <!-- Destination -->
                        <div class="mb-4">
                            <label for="destination_id" class="block text-sm font-medium text-gray-700">Destination</label>
                            <select name="destination_id" id="destination_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Select a destination...</option>
                                @foreach($destinations as $destination)
                                    <option value="{{ $destination->id }}" {{ old('destination_id', $sync->destination_id) == $destination->id ? 'selected' : '' }}>
                                        {{ $destination->name }} ({{ strtoupper($destination->type) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('destination_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <!-- Field Mappings -->
                        @if($sync->field_mappings && count($sync->field_mappings) > 0)
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Field Mappings</label>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Source Column</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Destination Field</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @foreach($sync->field_mappings as $sourceCol => $destField)
                                                <tr>
                                                    <td class="px-4 py-2 text-sm text-gray-900 font-mono">{{ $sourceCol }}</td>
                                                    <td class="px-4 py-2">
                                                        <input type="text"
                                                               name="field_mappings[{{ $sourceCol }}]"
                                                               value="{{ old('field_mappings.' . $sourceCol, $destField) }}"
                                                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm font-mono">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <!-- Sync Mode -->
                        <div class="mb-4">
                            <label for="sync_mode" class="block text-sm font-medium text-gray-700">Sync Mode</label>
                            <select name="sync_mode" id="sync_mode" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach(['insert', 'upsert', 'update'] as $mode)
                                    <option value="{{ $mode }}" {{ old('sync_mode', $sync->sync_mode) === $mode ? 'selected' : '' }}>{{ ucfirst($mode) }}</option>
                                @endforeach
                            </select>
                            @error('sync_mode') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <!-- Schedule -->
                        <div class="mb-4" x-data="{ scheduleType: '{{ old('schedule_type', $sync->schedule_type) }}' }">
                            <label for="schedule_type" class="block text-sm font-medium text-gray-700">Schedule</label>
                            <select name="schedule_type" id="schedule_type" x-model="scheduleType" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="manual">Manual</option>
                                <option value="hourly">Every Hour</option>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                            </select>

                            <div x-show="scheduleType === 'daily'" x-cloak class="mt-3">
                                <label class="block text-sm font-medium text-gray-700">Run at (UTC)</label>
                                <input type="time" name="schedule_config[time]"
                                       value="{{ old('schedule_config.time', $sync->schedule_config['time'] ?? '00:00') }}"
                                       class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div x-show="scheduleType === 'weekly'" x-cloak class="mt-3 space-y-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Day of Week</label>
                                    <select name="schedule_config[day]"
                                            class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $val => $label)
                                            <option value="{{ $val }}" {{ ($sync->schedule_config['day'] ?? 1) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Run at (UTC)</label>
                                    <input type="time" name="schedule_config[time]"
                                           value="{{ old('schedule_config.time', $sync->schedule_config['time'] ?? '00:00') }}"
                                           class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            </div>
                        </div>

                        <!-- Status -->
                        <div class="mb-6">
                            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" id="status"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="active" {{ old('status', $sync->status) === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="paused" {{ old('status', $sync->status) === 'paused' ? 'selected' : '' }}>Paused</option>
                                <option value="inactive" {{ old('status', $sync->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>

                        <div class="flex items-center justify-end space-x-4">
                            <a href="{{ route('syncs.show', $sync) }}" class="text-gray-600 hover:text-gray-900">Cancel</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                Update Sync
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <style>[x-cloak] { display: none !important; }</style>
</x-app-layout>
