<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Data Model') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('models.update', $model) }}" x-data="modelForm()">
                        @csrf
                        @method('PUT')

                        <!-- Name -->
                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700">Name *</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $model->name) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea name="description" id="description" rows="2"
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $model->description) }}</textarea>
                            @error('description')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Source -->
                        <div class="mb-4">
                            <label for="source_id" class="block text-sm font-medium text-gray-700">Source *</label>
                            <select name="source_id" id="source_id" x-model="sourceId" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Select a source...</option>
                                @foreach($sources as $source)
                                    <option value="{{ $source->id }}" {{ old('source_id', $model->source_id) == $source->id ? 'selected' : '' }}>
                                        {{ $source->name }} ({{ strtoupper($source->type) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('source_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Query Type -->
                        <div class="mb-4">
                            <label for="query_type" class="block text-sm font-medium text-gray-700">Query Type *</label>
                            <select name="query_type" id="query_type" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="raw_sql" {{ old('query_type', $model->query_type) == 'raw_sql' ? 'selected' : '' }}>Raw SQL</option>
                                <option value="dbt" {{ old('query_type', $model->query_type) == 'dbt' ? 'selected' : '' }}>DBT</option>
                            </select>
                            @error('query_type')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- SQL Query Editor -->
                        <div class="mb-4">
                            <label for="query" class="block text-sm font-medium text-gray-700 mb-2">SQL Query *</label>
                            <div class="border border-gray-300 rounded-md overflow-hidden">
                                <textarea name="query" id="query" x-model="query" required style="display: none;">{{ old('query', $model->query) }}</textarea>
                                <div id="editor" class="min-h-[300px]"></div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Write your SQL query to extract data from the source</p>
                            @error('query')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Preview Results Button -->
                        <div class="mb-6">
                            <button type="button" @click="previewQuery()" :disabled="!sourceId || !query || previewing"
                                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 disabled:opacity-50">
                                <svg x-show="previewing" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-show="!previewing">Preview Results</span>
                                <span x-show="previewing">Loading...</span>
                            </button>
                        </div>

                        <!-- Preview Results Section -->
                        <div x-show="previewResults" class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-3">Preview Results</h3>

                            <!-- Error Message -->
                            <div x-show="previewError" class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
                                <span x-text="previewError"></span>
                            </div>

                            <!-- Success - Show Results -->
                            <div x-show="!previewError && previewResults">
                                <div class="mb-3 text-sm text-gray-600">
                                    Showing <span x-text="rowCount"></span> rows
                                </div>

                                <!-- Columns detected -->
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Detected Columns</label>
                                    <div class="flex flex-wrap gap-2">
                                        <template x-for="column in columns" :key="column">
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded-full" x-text="column"></span>
                                        </template>
                                    </div>
                                </div>

                                <!-- Data table -->
                                <div class="border rounded-md overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <template x-for="column in columns" :key="column">
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" x-text="column"></th>
                                                </template>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <template x-for="(row, idx) in previewData" :key="idx">
                                                <tr>
                                                    <template x-for="column in columns" :key="column">
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900" x-text="row[column]"></td>
                                                    </template>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Primary Key Selection -->
                        <div class="mb-6" x-show="columns.length > 0 || primaryKey">
                            <label for="primary_key" class="block text-sm font-medium text-gray-700">Primary Key (Optional)</label>
                            <select name="primary_key" id="primary_key" x-model="primaryKey"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Select a primary key column...</option>
                                <template x-for="column in columns" :key="column">
                                    <option :value="column" x-text="column"></option>
                                </template>
                                <!-- Show current primary key if no columns detected yet -->
                                <template x-if="columns.length === 0 && primaryKey">
                                    <option :value="primaryKey" x-text="primaryKey" selected></option>
                                </template>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Select a unique identifier column for syncing (e.g., id, user_id, email)</p>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="flex items-center justify-end space-x-4">
                            <a href="{{ route('models.index') }}" class="text-gray-600 hover:text-gray-900">Cancel</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                Update Model
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <!-- CodeMirror 6 -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/codemirror.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/theme/material.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/sql/sql.min.js"></script>

    <script>
        function modelForm() {
            return {
                sourceId: '{{ old('source_id', $model->source_id) }}',
                query: `{{ old('query', str_replace(['`', "\n", "\r"], ['\\`', "\\n", ""], $model->query)) }}`.replace(/\\n/g, "\n"),
                primaryKey: '{{ old('primary_key', $model->primary_key) }}',
                previewing: false,
                previewResults: false,
                previewError: null,
                columns: [],
                previewData: [],
                rowCount: 0,
                editor: null,

                init() {
                    // Initialize CodeMirror
                    this.editor = CodeMirror(document.getElementById('editor'), {
                        value: this.query,
                        mode: 'text/x-sql',
                        theme: 'material',
                        lineNumbers: true,
                        lineWrapping: true,
                        indentUnit: 2,
                        tabSize: 2,
                        autofocus: true,
                    });

                    // Sync editor with Alpine state
                    this.editor.on('change', (editor) => {
                        this.query = editor.getValue();
                    });
                },

                previewQuery() {
                    if (!this.sourceId || !this.query) {
                        return;
                    }

                    this.previewing = true;
                    this.previewError = null;
                    this.previewResults = false;

                    fetch('{{ route('models.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            source_id: this.sourceId,
                            query: this.query
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.previewing = false;

                        if (data.success) {
                            this.previewResults = true;
                            this.columns = data.columns;
                            this.previewData = data.preview;
                            this.rowCount = data.row_count;
                        } else {
                            this.previewError = data.message || 'Failed to preview query';
                            this.previewResults = true;
                        }
                    })
                    .catch(error => {
                        this.previewing = false;
                        this.previewError = 'Network error: ' + error.message;
                        this.previewResults = true;
                    });
                }
            }
        }
    </script>
    @endpush

    <style>
        [x-cloak] { display: none !important; }
        .CodeMirror {
            height: 300px;
            font-size: 14px;
        }
    </style>
</x-app-layout>
