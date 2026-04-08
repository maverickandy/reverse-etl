<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Source: {{ $source->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h1 class="text-xl font-semibold text-gray-900 mb-6">{{ $source->name }}</h1>

                    <form method="POST" action="{{ route('sources.update', $source) }}" x-data="sourceEditForm()">
                        @csrf
                        @method('PUT')

                        <!-- Name -->
                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $source->name) }}" required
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
                                @foreach($availableTypes as $type)
                                    <option value="{{ $type }}" {{ $source->type === $type ? 'selected' : '' }}>{{ strtoupper($type) }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Status -->
                        <div class="mb-4">
                            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" id="status" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="active" {{ $source->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ $source->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>

                        <!-- PostgreSQL Credentials -->
                        <div x-show="selectedType === 'postgresql'" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">PostgreSQL Credentials</h3>
                            <p class="text-sm text-yellow-600 mb-4">Leave fields blank to keep existing credentials.</p>

                            <div class="mb-4">
                                <label for="host" class="block text-sm font-medium text-gray-700">Host</label>
                                <input type="text" name="credentials[host]" id="host"
                                       value="{{ old('credentials.host') }}"
                                       placeholder="Enter new host to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="port" class="block text-sm font-medium text-gray-700">Port</label>
                                <input type="number" name="credentials[port]" id="port"
                                       value="{{ old('credentials.port', '5432') }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="database" class="block text-sm font-medium text-gray-700">Database</label>
                                <input type="text" name="credentials[database]" id="database"
                                       value="{{ old('credentials.database') }}"
                                       placeholder="Enter new database to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                                <input type="text" name="credentials[username]" id="username"
                                       value="{{ old('credentials.username') }}"
                                       placeholder="Enter new username to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                <input type="password" name="credentials[password]"
                                       id="password" placeholder="Enter new password to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="sslmode" class="block text-sm font-medium text-gray-700">SSL Mode (Optional)</label>
                                <select name="credentials[sslmode]" id="sslmode"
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
                            <p class="text-sm text-yellow-600 mb-4">Re-enter credentials to update them.</p>

                            <div class="mb-4">
                                <label for="wc_store_url" class="block text-sm font-medium text-gray-700">Store URL</label>
                                <input type="text" name="credentials[store_url]" id="wc_store_url"
                                       value="{{ old('credentials.store_url') }}"
                                       placeholder="Enter new store URL to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="wc_consumer_key" class="block text-sm font-medium text-gray-700">Consumer Key</label>
                                <input type="text" name="credentials[consumer_key]" id="wc_consumer_key"
                                       value="{{ old('credentials.consumer_key') }}"
                                       placeholder="Enter new consumer key to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="wc_consumer_secret" class="block text-sm font-medium text-gray-700">Consumer Secret</label>
                                <input type="password" name="credentials[consumer_secret]" id="wc_consumer_secret"
                                       placeholder="Enter new consumer secret to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>

                        <!-- Shopify Credentials -->
                        <div x-show="selectedType === 'shopify'" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Shopify Credentials</h3>
                            <p class="text-sm text-yellow-600 mb-4">Re-enter credentials to update them.</p>

                            <div class="mb-4">
                                <label for="shopify_shop_domain" class="block text-sm font-medium text-gray-700">Shop Domain</label>
                                <input type="text" name="credentials[shop_domain]" id="shopify_shop_domain"
                                       value="{{ old('credentials.shop_domain', $source->credentials['shop_domain'] ?? '') }}"
                                       placeholder="myshop.myshopify.com"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="shopify_access_token" class="block text-sm font-medium text-gray-700">Access Token</label>
                                <input type="password" name="credentials[access_token]" id="shopify_access_token"
                                       placeholder="Enter new access token to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="flex items-center justify-end space-x-4 mt-6">
                            <a href="{{ route('sources.show', $source) }}" class="text-gray-600 hover:text-gray-900">Cancel</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                Update Source
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function sourceEditForm() {
            return {
                selectedType: '{{ $source->type }}',
            }
        }
    </script>
    @endpush

    <style>
        [x-cloak] { display: none !important; }
    </style>
</x-app-layout>
