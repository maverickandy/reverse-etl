# WooCommerce Source Connector Implementation Plan

> **For agentic workers:** REQUIRED: Use superpowers:subagent-driven-development (if subagents available) or superpowers:executing-plans to implement this plan. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a WooCommerce source connector that extracts customer records via the WooCommerce REST API v3 and integrates with the existing sync pipeline.

**Architecture:** A new `WooCommerceConnector` class implements the `SourceConnector` interface, registered in `ConnectorFactory` under the key `'woocommerce'`. It uses `Illuminate\Support\Facades\Http` with Basic auth, paginates through `/wp-json/wc/v3/customers`, and flattens nested `billing`/`shipping` objects into prefixed columns before yielding batches. No changes to the sync engine are needed.

**Tech Stack:** PHP 8.2, Laravel 12, `Illuminate\Support\Facades\Http`, PHPUnit with `Http::fake()` / `Http::sequence()`, Alpine.js (UI).

**Spec:** `docs/superpowers/specs/2026-04-07-woocommerce-source-connector-design.md`

---

## File Map

| File | Action | Responsibility |
|---|---|---|
| `app/Services/Connectors/Sources/WooCommerceConnector.php` | CREATE | All connector logic: validate, test, discover, extract |
| `app/Services/Connectors/ConnectorFactory.php` | MODIFY | Register `'woocommerce'` in the source registry |
| `tests/Unit/Connectors/WooCommerceConnectorTest.php` | CREATE | 11 unit tests covering all public behaviour |
| `tests/Unit/Connectors/PostgreSQLConnectorTest.php` | MODIFY | Fix pre-existing `table_name` → `name` key bug (line 84) |
| `resources/views/sources/create.blade.php` | MODIFY | Move `x-for` loop outside PostgreSQL div; add WooCommerce keys + section |
| `resources/views/sources/edit.blade.php` | MODIFY | Add WooCommerce static credential section |

---

## Task 1: Fix pre-existing PostgreSQL test bug

**Files:**
- Modify: `tests/Unit/Connectors/PostgreSQLConnectorTest.php:84`

- [ ] **Step 1: Run the existing test to see the current state**

```bash
cd /Users/andrew/Documents/rETL/reverse-etl
php artisan test --filter PostgreSQLConnectorTest::test_discover_schema_returns_tables_and_columns
```

Expected: PASS (the test only runs when the DB has tables; the assertion at line 84 is inside an `if (!empty($schema))` guard so it may not be reached on a fresh DB).

- [ ] **Step 2: Fix the assertion**

In `tests/Unit/Connectors/PostgreSQLConnectorTest.php`, change line 84:

```php
// Before:
$this->assertArrayHasKey('table_name', $firstTable);

// After:
$this->assertArrayHasKey('name', $firstTable);
```

- [ ] **Step 3: Run all tests to confirm no regressions**

```bash
php artisan test
```

Expected: 141 passed, 0 failed.

- [ ] **Step 4: Commit**

```bash
git add tests/Unit/Connectors/PostgreSQLConnectorTest.php
git commit -m "fix: correct discoverSchema key assertion from table_name to name"
```

---

## Task 2: Create WooCommerceConnector with failing tests

**Files:**
- Create: `tests/Unit/Connectors/WooCommerceConnectorTest.php`
- Create: `app/Services/Connectors/Sources/WooCommerceConnector.php` (stub only at this stage)

- [ ] **Step 1: Create the test file**

Create `tests/Unit/Connectors/WooCommerceConnectorTest.php`:

```php
<?php

namespace Tests\Unit\Connectors;

use App\Services\Connectors\Sources\WooCommerceConnector;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WooCommerceConnectorTest extends TestCase
{
    protected WooCommerceConnector $connector;

    protected array $credentials = [
        'store_url'       => 'https://myshop.com',
        'consumer_key'    => 'ck_test',
        'consumer_secret' => 'cs_test',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->connector = new WooCommerceConnector();
    }

    // --- Accessor tests ---

    public function test_get_type_returns_woocommerce(): void
    {
        $this->assertEquals('woocommerce', $this->connector->getType());
    }

    public function test_get_required_credentials(): void
    {
        $this->assertEquals(
            ['store_url', 'consumer_key', 'consumer_secret'],
            $this->connector->getRequiredCredentials()
        );
    }

    // --- testConnection ---

    public function test_test_connection_succeeds(): void
    {
        Http::fake(['*' => Http::response([['id' => 1]], 200)]);

        $result = $this->connector->testConnection($this->credentials);

        $this->assertTrue($result);
        Http::assertSent(function ($request) {
            return $request->hasHeader(
                'Authorization',
                'Basic ' . base64_encode('ck_test:cs_test')
            );
        });
    }

    public function test_test_connection_fails_on_non_2xx(): void
    {
        Http::fake(['*' => Http::response([], 401)]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/HTTP 401/');

        $this->connector->testConnection($this->credentials);
    }

    public function test_test_connection_fails_on_network_error(): void
    {
        Http::fake(['*' => function () {
            throw new ConnectionException('Connection refused');
        }]);

        $this->expectException(\Exception::class);

        $this->connector->testConnection($this->credentials);
    }

    // --- extractData ---

    protected function makeCustomer(int $id, string $city = 'London'): array
    {
        return [
            'id'            => $id,
            'email'         => "customer{$id}@example.com",
            'first_name'    => 'Test',
            'last_name'     => 'Customer',
            'username'      => "customer{$id}",
            'date_created'  => '2024-01-01T00:00:00',
            'date_modified' => '2024-01-02T00:00:00',
            'orders_count'  => 5,
            'total_spent'   => '150.00',
            'billing'  => [
                'first_name' => 'Test', 'last_name' => 'Customer',
                'address_1'  => '1 Main St', 'address_2' => '',
                'city'       => $city, 'state' => 'LDN',
                'postcode'   => 'EC1A', 'country' => 'GB',
                'email'      => "customer{$id}@example.com", 'phone' => '01234567890',
            ],
            'shipping' => [
                'first_name' => 'Test', 'last_name' => 'Customer',
                'address_1'  => '1 Main St', 'address_2' => '',
                'city'       => $city, 'state' => 'LDN',
                'postcode'   => 'EC1A', 'country' => 'GB',
            ],
        ];
    }

    public function test_extract_data_returns_generator(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push([$this->makeCustomer(1)], 200)
                ->push([], 200),
        ]);

        $result = $this->connector->extractData($this->credentials, '');

        $this->assertInstanceOf(Generator::class, $result);
    }

    public function test_extract_data_flattens_billing_and_shipping(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push([$this->makeCustomer(1, 'Paris')], 200)
                ->push([], 200),
        ]);

        $batches = iterator_to_array($this->connector->extractData($this->credentials, ''));
        $row = $batches[0][0];

        $this->assertEquals('Paris', $row['billing_city']);
        $this->assertEquals('Paris', $row['shipping_city']);
        $this->assertArrayNotHasKey('billing', $row);
        $this->assertArrayNotHasKey('shipping', $row);
    }

    public function test_extract_data_paginates_until_last_page(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push([$this->makeCustomer(1), $this->makeCustomer(2)], 200)
                ->push([], 200),
        ]);

        $batches = iterator_to_array(
            $this->connector->extractData($this->credentials, '', 2)
        );

        Http::assertSentCount(2);
        $this->assertCount(1, $batches);
        $this->assertCount(2, $batches[0]);
    }

    public function test_extract_data_stops_on_partial_page(): void
    {
        Http::fake(['*' => Http::response([$this->makeCustomer(1)], 200)]);

        $batches = iterator_to_array(
            $this->connector->extractData($this->credentials, '', 10)
        );

        Http::assertSentCount(1);
        $this->assertCount(1, $batches);
        $this->assertCount(1, $batches[0]);
    }

    public function test_extract_data_stops_on_exact_full_last_page(): void
    {
        // batchSize=2, page 1 returns exactly 2 (full page), page 2 returns []
        Http::fake([
            '*' => Http::sequence()
                ->push([$this->makeCustomer(1), $this->makeCustomer(2)], 200)
                ->push([], 200),
        ]);

        $batches = iterator_to_array(
            $this->connector->extractData($this->credentials, '', 2)
        );

        Http::assertSentCount(2);
        $this->assertCount(1, $batches);
    }

    // --- discoverSchema ---

    public function test_discover_schema_returns_customers_table(): void
    {
        $schema = $this->connector->discoverSchema($this->credentials);

        $this->assertCount(1, $schema);
        $this->assertEquals('customers', $schema[0]['name']);
        $this->assertCount(27, $schema[0]['columns']);

        $columnNames = array_column($schema[0]['columns'], 'name');
        $this->assertContains('billing_city', $columnNames);
        $this->assertContains('shipping_country', $columnNames);
        $this->assertContains('id', $columnNames);
    }
}
```

- [ ] **Step 2: Run the tests to confirm they fail (class not found)**

```bash
php artisan test --filter WooCommerceConnectorTest
```

Expected: Error — `Class "App\Services\Connectors\Sources\WooCommerceConnector" not found`

- [ ] **Step 3: Create a minimal stub so tests fail properly (not with class-not-found)**

Create `app/Services/Connectors/Sources/WooCommerceConnector.php`:

```php
<?php

namespace App\Services\Connectors\Sources;

use App\Services\Connectors\Contracts\SourceConnector;
use Generator;

class WooCommerceConnector implements SourceConnector
{
    public function getType(): string { return ''; }
    public function getRequiredCredentials(): array { return []; }
    public function testConnection(array $credentials): bool { return false; }
    public function discoverSchema(array $credentials): array { return []; }
    public function extractData(array $credentials, string $query, int $batchSize = 1000): Generator
    {
        yield [];
    }
}
```

- [ ] **Step 4: Run tests again — now they should fail with assertion errors (not class-not-found)**

```bash
php artisan test --filter WooCommerceConnectorTest
```

Expected: Multiple FAILs with assertion mismatches (e.g. `'woocommerce' != ''`), not exceptions about missing classes.

---

## Task 3: Implement `getType`, `getRequiredCredentials`, and `validateCredentials`

**Files:**
- Modify: `app/Services/Connectors/Sources/WooCommerceConnector.php`

- [ ] **Step 1: Replace stub with full implementation of the three simple methods**

Replace the contents of `WooCommerceConnector.php` with:

```php
<?php

namespace App\Services\Connectors\Sources;

use App\Services\Connectors\Contracts\SourceConnector;
use Exception;
use Generator;
use Illuminate\Support\Facades\Http;

class WooCommerceConnector implements SourceConnector
{
    public function getType(): string
    {
        return 'woocommerce';
    }

    public function getRequiredCredentials(): array
    {
        return ['store_url', 'consumer_key', 'consumer_secret'];
    }

    public function testConnection(array $credentials): bool
    {
        // TODO: implement in Task 4
        return false;
    }

    public function discoverSchema(array $credentials): array
    {
        // TODO: implement in Task 5
        return [];
    }

    public function extractData(array $credentials, string $query, int $batchSize = 1000): Generator
    {
        // TODO: implement in Task 6
        yield [];
    }

    // -------------------------------------------------------------------------

    private function validateCredentials(array $credentials): void
    {
        foreach (['store_url', 'consumer_key', 'consumer_secret'] as $field) {
            if (empty($credentials[$field])) {
                throw new Exception("Missing required credential: {$field}");
            }
        }

        if (! filter_var($credentials['store_url'], FILTER_VALIDATE_URL)) {
            throw new Exception('Invalid store_url: must be a valid URL');
        }
    }

    private function baseUrl(array $credentials): string
    {
        return rtrim($credentials['store_url'], '/');
    }

    private function flattenCustomer(array $c): array
    {
        return [
            'id'            => $c['id'],
            'email'         => $c['email'],
            'first_name'    => $c['first_name'],
            'last_name'     => $c['last_name'],
            'username'      => $c['username'],
            'date_created'  => $c['date_created'],
            'date_modified' => $c['date_modified'],
            'orders_count'  => $c['orders_count'],
            'total_spent'   => $c['total_spent'],
            'billing_first_name'  => $c['billing']['first_name']  ?? null,
            'billing_last_name'   => $c['billing']['last_name']   ?? null,
            'billing_address_1'   => $c['billing']['address_1']   ?? null,
            'billing_address_2'   => $c['billing']['address_2']   ?? null,
            'billing_city'        => $c['billing']['city']        ?? null,
            'billing_state'       => $c['billing']['state']       ?? null,
            'billing_postcode'    => $c['billing']['postcode']    ?? null,
            'billing_country'     => $c['billing']['country']     ?? null,
            'billing_email'       => $c['billing']['email']       ?? null,
            'billing_phone'       => $c['billing']['phone']       ?? null,
            'shipping_first_name' => $c['shipping']['first_name'] ?? null,
            'shipping_last_name'  => $c['shipping']['last_name']  ?? null,
            'shipping_address_1'  => $c['shipping']['address_1']  ?? null,
            'shipping_address_2'  => $c['shipping']['address_2']  ?? null,
            'shipping_city'       => $c['shipping']['city']       ?? null,
            'shipping_state'      => $c['shipping']['state']      ?? null,
            'shipping_postcode'   => $c['shipping']['postcode']   ?? null,
            'shipping_country'    => $c['shipping']['country']    ?? null,
        ];
    }
}
```

- [ ] **Step 2: Run the accessor tests**

```bash
php artisan test --filter "WooCommerceConnectorTest::test_get_type_returns_woocommerce"
php artisan test --filter "WooCommerceConnectorTest::test_get_required_credentials"
```

Expected: Both PASS.

---

## Task 4: Implement `testConnection`

**Files:**
- Modify: `app/Services/Connectors/Sources/WooCommerceConnector.php`

- [ ] **Step 1: Replace the `testConnection` stub with the real implementation**

```php
public function testConnection(array $credentials): bool
{
    $this->validateCredentials($credentials);

    $url     = $this->baseUrl($credentials) . '/wp-json/wc/v3/customers?per_page=1';
    $timeout = (int) ($credentials['timeout'] ?? 30);

    try {
        $response = Http::withBasicAuth(
            $credentials['consumer_key'],
            $credentials['consumer_secret']
        )->timeout($timeout)->get($url);

        if ($response->successful()) {
            return true;
        }

        throw new Exception('WooCommerce connection failed: HTTP ' . $response->status());

    } catch (Exception $e) {
        throw new Exception('WooCommerce connection failed: ' . $e->getMessage());
    }
}
```

- [ ] **Step 2: Run connection tests**

```bash
php artisan test --filter "WooCommerceConnectorTest::test_test_connection"
```

Expected: 3 tests pass (`succeeds`, `fails_on_non_2xx`, `fails_on_network_error`).

---

## Task 5: Implement `discoverSchema`

**Files:**
- Modify: `app/Services/Connectors/Sources/WooCommerceConnector.php`

- [ ] **Step 1: Replace the `discoverSchema` stub**

```php
public function discoverSchema(array $credentials): array
{
    return [
        [
            'name'    => 'customers',
            'columns' => [
                ['name' => 'id',                   'type' => 'integer',  'nullable' => false, 'default' => null],
                ['name' => 'email',                'type' => 'string',   'nullable' => false, 'default' => null],
                ['name' => 'first_name',           'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'last_name',            'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'username',             'type' => 'string',   'nullable' => false, 'default' => null],
                ['name' => 'date_created',         'type' => 'datetime', 'nullable' => true,  'default' => null],
                ['name' => 'date_modified',        'type' => 'datetime', 'nullable' => true,  'default' => null],
                ['name' => 'orders_count',         'type' => 'integer',  'nullable' => false, 'default' => 0],
                ['name' => 'total_spent',          'type' => 'string',   'nullable' => false, 'default' => '0.00'],
                ['name' => 'billing_first_name',   'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_last_name',    'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_address_1',    'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_address_2',    'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_city',         'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_state',        'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_postcode',     'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_country',      'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_email',        'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'billing_phone',        'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_first_name',  'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_last_name',   'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_address_1',   'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_address_2',   'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_city',        'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_state',       'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_postcode',    'type' => 'string',   'nullable' => true,  'default' => null],
                ['name' => 'shipping_country',     'type' => 'string',   'nullable' => true,  'default' => null],
            ],
        ],
    ];
}
```

- [ ] **Step 2: Run the schema test**

```bash
php artisan test --filter "WooCommerceConnectorTest::test_discover_schema_returns_customers_table"
```

Expected: PASS.

---

## Task 6: Implement `extractData`

**Files:**
- Modify: `app/Services/Connectors/Sources/WooCommerceConnector.php`

- [ ] **Step 1: Replace the `extractData` stub**

```php
public function extractData(array $credentials, string $query, int $batchSize = 1000): Generator
{
    $this->validateCredentials($credentials);

    $base    = $this->baseUrl($credentials);
    $timeout = (int) ($credentials['timeout'] ?? 30);
    $page    = 1;

    while (true) {
        $url = "{$base}/wp-json/wc/v3/customers?page={$page}&per_page={$batchSize}";

        $response = Http::withBasicAuth(
            $credentials['consumer_key'],
            $credentials['consumer_secret']
        )->timeout($timeout)->get($url);

        if (! $response->successful()) {
            throw new Exception('WooCommerce extraction failed: HTTP ' . $response->status());
        }

        $data = $response->json();
        $rows = array_map([$this, 'flattenCustomer'], $data);

        if (empty($rows)) {
            return; // WooCommerce returns [] after the last page
        }

        yield $rows;

        if (count($rows) < $batchSize) {
            return; // Partial page = we're on the last page
        }

        $page++;
    }
}
```

- [ ] **Step 2: Run all extractData and full connector tests**

```bash
php artisan test --filter WooCommerceConnectorTest
```

Expected: All 11 tests pass.

---

## Task 7: Register in ConnectorFactory

**Files:**
- Modify: `app/Services/Connectors/ConnectorFactory.php`

- [ ] **Step 1: Add the import and registry entry**

Add `use App\Services\Connectors\Sources\WooCommerceConnector;` alongside the existing `PostgreSQLConnector` import.

Add `'woocommerce' => WooCommerceConnector::class,` to `$sourceConnectors`:

```php
use App\Services\Connectors\Sources\PostgreSQLConnector;
use App\Services\Connectors\Sources\WooCommerceConnector;

// ...

protected array $sourceConnectors = [
    'postgresql'  => PostgreSQLConnector::class,
    'woocommerce' => WooCommerceConnector::class,
];
```

- [ ] **Step 2: Run full test suite**

```bash
php artisan test
```

Expected: All tests pass (141 + 11 = 152).

- [ ] **Step 3: Commit connector + factory**

```bash
git add app/Services/Connectors/Sources/WooCommerceConnector.php \
        app/Services/Connectors/ConnectorFactory.php \
        tests/Unit/Connectors/WooCommerceConnectorTest.php
git commit -m "feat: add WooCommerce source connector for customer data"
```

---

## Task 8: Update create view

**Files:**
- Modify: `resources/views/sources/create.blade.php`

The create view currently has the `<template x-for>` hidden-input loop **inside** the PostgreSQL `x-show` div (lines 86-88). It must be moved outside so WooCommerce credentials also get serialised on form submit.

- [ ] **Step 1: Move the `x-for` loop and add WooCommerce keys + section**

In `resources/views/sources/create.blade.php`:

**a)** Remove the `<template x-for>` block from inside the PostgreSQL div (currently lines 85-88):
```html
                            <!-- Hidden inputs to submit credentials -->
                            <template x-for="(value, key) in credentials" :key="key">
                                <input type="hidden" :name="'credentials[' + key + ']'" :value="value">
                            </template>
```

**b)** Place it right after the closing `</div>` of the PostgreSQL section (line 89) and right before the `<!-- Test Connection Button -->` comment:
```html
                        <!-- Hidden inputs to submit credentials for all connector types -->
                        <template x-for="(value, key) in credentials" :key="key">
                            <input type="hidden" :name="'credentials[' + key + ']'" :value="value">
                        </template>
```

**c)** Add the WooCommerce credentials section between the PostgreSQL `</div>` and the moved `<template>`:
```html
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
```

**d)** Add WooCommerce keys to the `credentials` object defaults in `sourceForm()` (around line 125):
```js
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
},
```

- [ ] **Step 2: Verify the test for create form passes (no regression)**

```bash
php artisan test --filter "SourceControllerTest::test_create_displays_form"
```

Expected: PASS.

- [ ] **Step 3: Run full test suite**

```bash
php artisan test
```

Expected: All 152 tests pass.

---

## Task 9: Update edit view

**Files:**
- Modify: `resources/views/sources/edit.blade.php`

- [ ] **Step 1: Add the WooCommerce section after the PostgreSQL section**

In `resources/views/sources/edit.blade.php`, after the closing `</div>` of the PostgreSQL section (the one with `x-show="selectedType === 'postgresql'"`), add:

```html
                        <!-- WooCommerce Credentials -->
                        <div x-show="selectedType === 'woocommerce'" x-cloak>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">WooCommerce Credentials</h3>
                            <p class="text-sm text-yellow-600 mb-4">Re-enter credentials to update them.</p>

                            <div class="mb-4">
                                <label for="wc_store_url" class="block text-sm font-medium text-gray-700">Store URL</label>
                                <input type="text" name="credentials[store_url]" id="wc_store_url"
                                       placeholder="Enter new store URL to change"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="mb-4">
                                <label for="wc_consumer_key" class="block text-sm font-medium text-gray-700">Consumer Key</label>
                                <input type="text" name="credentials[consumer_key]" id="wc_consumer_key"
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
```

- [ ] **Step 2: Run full test suite**

```bash
php artisan test
```

Expected: All 152 tests pass.

- [ ] **Step 3: Commit UI changes**

```bash
git add resources/views/sources/create.blade.php \
        resources/views/sources/edit.blade.php
git commit -m "feat: add WooCommerce credential fields to source create/edit views"
```

---

## Task 10: Final verification

- [ ] **Step 1: Run the complete test suite one final time**

```bash
php artisan test
```

Expected: 152 passed, 0 failed.

- [ ] **Step 2: Rebuild compiled assets**

```bash
npm run build
```

Expected: Build succeeds with no errors.

- [ ] **Step 3: Smoke test via curl — confirm woocommerce appears in the type dropdown**

```bash
curl -s http://127.0.0.1:8000/sources/create | grep -i woocommerce
```

Expected: Output contains `woocommerce` (from the option value in the type select dropdown).
