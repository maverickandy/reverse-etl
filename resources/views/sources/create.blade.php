<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create Source') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('sources.store') }}" x-data="sourceForm()">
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

                        <!-- PostgreSQL Credentials -->
                        <div x-show="selectedType === 'postgresql'" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">PostgreSQL Credentials</h3>

                            <div class="mb-4">
                                <label for="host" class="block text-sm font-medium text-gray-700">Host</label>
                                <input type="text" id="host" x-model="credentials.host"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="port" class="block text-sm font-medium text-gray-700">Port</label>
                                <input type="number" id="port" x-model="credentials.port" value="5432"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="database" class="block text-sm font-medium text-gray-700">Database</label>
                                <input type="text" id="database" x-model="credentials.database"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                                <input type="text" id="username" x-model="credentials.username"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                <input type="password" id="password" x-model="credentials.password"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="sslmode" class="block text-sm font-medium text-gray-700">SSL Mode (Optional)</label>
                                <select id="sslmode" x-model="credentials.sslmode"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">None</option>
                                    <option value="require">Require</option>
                                    <option value="prefer">Prefer</option>
                                    <option value="disable">Disable</option>
                                </select>
                            </div>

                        </div>

                        <!-- WooCommerce Credentials -->
                        <div x-show="selectedType === 'woocommerce'" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">WooCommerce Credentials</h3>

                            <div class="mb-4">
                                <label for="wc_store_url" class="block text-sm font-medium text-gray-700">Store URL</label>
                                <input type="text" id="wc_store_url" x-model="credentials.store_url"
                                       placeholder="https://myshop.com"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="wc_consumer_key" class="block text-sm font-medium text-gray-700">Consumer Key</label>
                                <input type="text" id="wc_consumer_key" x-model="credentials.consumer_key"
                                       placeholder="ck_…"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="wc_consumer_secret" class="block text-sm font-medium text-gray-700">Consumer Secret</label>
                                <input type="password" id="wc_consumer_secret" x-model="credentials.consumer_secret"
                                       placeholder="cs_…"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>

                        <!-- Shopify Credentials -->
                        <div x-show="selectedType === 'shopify'" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Shopify Credentials</h3>

                            <div class="mb-4">
                                <label for="shopify_shop_domain" class="block text-sm font-medium text-gray-700">Shop Domain</label>
                                <input type="text" id="shopify_shop_domain" x-model="credentials.shop_domain"
                                       placeholder="myshop.myshopify.com"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="shopify_access_token" class="block text-sm font-medium text-gray-700">Access Token</label>
                                <input type="password" id="shopify_access_token" x-model="credentials.access_token"
                                       placeholder="shpat_…"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>

                        <!-- Hidden inputs to submit credentials -->
                        <template x-for="(value, key) in credentials" :key="key">
                            <input type="hidden" :name="'credentials[' + key + ']'" :value="value">
                        </template>

                        <!-- Test Connection Button -->
                        <div class="mb-6" x-show="selectedType">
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
                            <a href="{{ route('sources.index') }}" class="text-gray-600 hover:text-gray-900">Cancel</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                Create Source
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function sourceForm() {
            return {
                selectedType: '{{ old('type') }}',
                credentials: {
                    host: '',  // SECURITY: Never repopulate credentials
                    port: '5432',
                    database: '',
                    username: '',
                    password: '',  // SECURITY: Never repopulate passwords
                    sslmode: '',
                    store_url: '',
                    consumer_key: '',
                    consumer_secret: '',
                    shop_domain: '',
                    access_token: '',
                },
                testing: false,
                testResult: null,
                testError: '',

                testConnection() {
                    this.testing = true;
                    this.testResult = null;
                    this.testError = '';

                    fetch('{{ route('sources.test') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            type: this.selectedType,
                            credentials: this.credentials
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
