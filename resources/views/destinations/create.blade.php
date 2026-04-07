<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create Destination') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('destinations.store') }}" x-data="destinationForm()">
                        @csrf

                        <!-- Name -->
                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Type -->
                        <div class="mb-4">
                            <label for="type" class="block text-sm font-medium text-gray-700">Type</label>
                            <select name="type" id="type" x-model="selectedType" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Select a type...</option>
                                @foreach($availableTypes as $type)
                                    <option value="{{ $type }}">{{ strtoupper($type) }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Webhook Configuration -->
                        <div x-show="selectedType === 'webhook'" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Webhook Configuration</h3>

                            <!-- URL (Required) -->
                            <div class="mb-4">
                                <label for="url" class="block text-sm font-medium text-gray-700">Webhook URL *</label>
                                <input type="url" id="url" x-model="config.url" placeholder="https://api.example.com/webhook"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p class="mt-1 text-xs text-gray-500">The HTTP endpoint where data will be sent</p>
                            </div>

                            <!-- Batch Mode -->
                            <div class="mb-4">
                                <label class="flex items-center">
                                    <input type="checkbox" x-model="config.batch_mode" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <span class="ml-2 text-sm text-gray-700">Send records in batch mode</span>
                                </label>
                                <p class="mt-1 text-xs text-gray-500">When enabled, all records are sent in a single request. Otherwise, records are sent one at a time.</p>
                            </div>

                            <h4 class="text-md font-medium text-gray-900 mb-3 mt-6">Authentication (Optional)</h4>

                            <!-- Auth Type -->
                            <div class="mb-4">
                                <label for="auth_type" class="block text-sm font-medium text-gray-700">Authentication Type</label>
                                <select id="auth_type" x-model="credentials.auth_type"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">None</option>
                                    <option value="bearer">Bearer Token</option>
                                    <option value="api_key">API Key</option>
                                    <option value="basic">Basic Auth</option>
                                </select>
                            </div>

                            <!-- Auth Value -->
                            <div class="mb-4" x-show="credentials.auth_type">
                                <label for="auth_value" class="block text-sm font-medium text-gray-700">
                                    <span x-show="credentials.auth_type === 'bearer'">Bearer Token</span>
                                    <span x-show="credentials.auth_type === 'api_key'">API Key</span>
                                    <span x-show="credentials.auth_type === 'basic'">Basic Auth Value</span>
                                </label>
                                <input type="password" id="auth_value" x-model="credentials.auth_value"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p class="mt-1 text-xs text-gray-500" x-show="credentials.auth_type === 'basic'">
                                    For Basic Auth, provide the Base64 encoded value of username:password
                                </p>
                            </div>

                            <!-- Timeout -->
                            <div class="mb-4">
                                <label for="timeout" class="block text-sm font-medium text-gray-700">Request Timeout (seconds)</label>
                                <input type="number" id="timeout" x-model="credentials.timeout" min="1" max="300" value="30"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <!-- Max Retries -->
                            <div class="mb-4">
                                <label for="max_retries" class="block text-sm font-medium text-gray-700">Max Retries</label>
                                <input type="number" id="max_retries" x-model="credentials.max_retries" min="0" max="10" value="3"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <!-- Hidden inputs for config -->
                            <template x-for="(value, key) in config" :key="key">
                                <input type="hidden" :name="'config[' + key + ']'" :value="value">
                            </template>

                            <!-- Hidden inputs for credentials -->
                            <template x-for="(value, key) in credentials" :key="key">
                                <input type="hidden" :name="'credentials[' + key + ']'" :value="value" x-show="value">
                            </template>
                        </div>

                        <!-- Test Connection Button -->
                        <div class="mb-6" x-show="selectedType && config.url">
                            <button type="button" @click="testConnection()" :disabled="testing"
                                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 disabled:opacity-50">
                                <span x-show="!testing">Test Connection</span>
                                <span x-show="testing">Testing...</span>
                            </button>

                            <div x-show="testResult" class="mt-2">
                                <div x-show="testResult === 'success'" class="text-sm text-green-600">
                                    ✓ Connection successful!
                                </div>
                                <div x-show="testResult === 'error'" class="text-sm text-red-600" x-text="testError"></div>
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="flex items-center justify-end space-x-4">
                            <a href="{{ route('destinations.index') }}" class="text-gray-600 hover:text-gray-900">Cancel</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                Create Destination
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function destinationForm() {
            return {
                selectedType: '{{ old('type') }}',
                config: {
                    url: '',  // SECURITY: Never repopulate config with sensitive URLs
                    batch_mode: true
                },
                credentials: {
                    auth_type: '',
                    auth_value: '',  // SECURITY: Never repopulate tokens/API keys
                    timeout: 30,
                    max_retries: 3
                },
                testing: false,
                testResult: null,
                testError: '',

                testConnection() {
                    if (!this.config.url) {
                        this.testResult = 'error';
                        this.testError = 'Webhook URL is required';
                        return;
                    }

                    this.testing = true;
                    this.testResult = null;
                    this.testError = '';

                    fetch('{{ route('destinations.test') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            type: this.selectedType,
                            credentials: this.credentials,
                            config: this.config
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.testing = false;
                        if (data.success) {
                            this.testResult = 'success';
                        } else {
                            this.testResult = 'error';
                            this.testError = data.message || 'Connection failed';
                        }
                    })
                    .catch(error => {
                        this.testing = false;
                        this.testResult = 'error';
                        this.testError = 'Network error: ' + error.message;
                    });
                }
            }
        }
    </script>
    @endpush

    <style>
        [x-cloak] { display: none !important; }
    </style>
</x-app-layout>
