<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $source->name }}
            </h2>
            <a href="{{ route('sources.edit', $source) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                Edit Source
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <h1 class="text-2xl font-bold text-gray-900">{{ $source->name }}</h1>

            @if (session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Details Card -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Source Details</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Name</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $source->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Type</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ strtoupper($source->type) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Status</dt>
                            <dd class="mt-1">
                                @php $color = $source->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; @endphp
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $color }}">{{ ucfirst($source->status) }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Data Models</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $source->dataModels->count() }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Data Models -->
            @if($source->dataModels->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Data Models</h3>
                    </div>
                    <ul class="divide-y divide-gray-200">
                        @foreach($source->dataModels as $model)
                            <li class="px-6 py-4 flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-900">{{ $model->name }}</span>
                                <a href="{{ route('models.show', $model) }}" class="text-sm text-indigo-600 hover:text-indigo-900">View</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <a href="{{ route('sources.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Back to Sources</a>
            </div>
        </div>
    </div>
</x-app-layout>
