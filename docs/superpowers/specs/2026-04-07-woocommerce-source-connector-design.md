# WooCommerce Source Connector — Design Spec

**Date:** 2026-04-07
**Status:** Approved

---

## Overview

Add WooCommerce as a source connector for the rETL reverse-ETL platform. The connector extracts customer records from a WooCommerce store via the REST API v3 and feeds them into the existing sync pipeline.

Scope is intentionally narrow: **customers only**. No orders, products, or other resources. Fields `role`, `avatar_url`, and `is_paying_customer` are intentionally excluded to keep the schema focused on contact/address data.

---

## Architecture

Follows the existing `SourceConnector` interface pattern (same as `PostgreSQLConnector`). Registered in `ConnectorFactory` under the key `'woocommerce'`. No changes to the sync engine, job, or data model pipeline are needed.

**HTTP client:** Uses `Illuminate\Support\Facades\Http` (consistent with `WebhookConnector` and required for `Http::fake()` in tests).

**Type string:** `'woocommerce'` (lowercase, no underscore). This exact string is returned by `getType()`, stored in `sources.type`, and must match the key in `ConnectorFactory::$sourceConnectors`. Any mismatch causes `InvalidArgumentException` at runtime in `ExecuteSyncJob`.

---

## Credentials

| Field | Description |
|---|---|
| `store_url` | Base URL of the WooCommerce store (e.g. `https://myshop.com`) |
| `consumer_key` | WooCommerce REST API consumer key (`ck_…`) |
| `consumer_secret` | WooCommerce REST API consumer secret (`cs_…`) |

Authentication uses HTTP Basic auth: `consumer_key` as username, `consumer_secret` as password. An optional `timeout` credential (integer seconds, default 30) is also supported but not required.

### `validateCredentials(array $credentials): void` (private)

1. Check `store_url` is set and non-empty; throw `Exception("Missing required credential: store_url")` if not
2. Check `consumer_key` is set and non-empty; throw `Exception("Missing required credential: consumer_key")` if not
3. Check `consumer_secret` is set and non-empty; throw `Exception("Missing required credential: consumer_secret")` if not
4. Validate `store_url` via `filter_var($url, FILTER_VALIDATE_URL)`; throw `Exception("Invalid store_url: must be a valid URL")` if invalid
5. Normalise: `rtrim($credentials['store_url'], '/')` before building API URLs

---

## Interface Implementation

### `getType(): string`
Returns `'woocommerce'`.

### `getRequiredCredentials(): array`
Returns `['store_url', 'consumer_key', 'consumer_secret']`. The optional `timeout` field is not listed here.

### `testConnection(array $credentials): bool`

1. Call `validateCredentials($credentials)`
2. Send `GET {store_url}/wp-json/wc/v3/customers?per_page=1` via `Http::withBasicAuth($key, $secret)->timeout($timeout)->get($url)`
3. If `$response->successful()`, return `true`
4. Otherwise throw `Exception("WooCommerce connection failed: HTTP " . $response->status())` — **never return `false`**; `SourceController::test()` only catches exceptions, so returning false would incorrectly yield `success: true`
5. Wrap any transport exception in catch: `throw new Exception("WooCommerce connection failed: " . $e->getMessage())`

### `discoverSchema(array $credentials): array`

Returns a hardcoded schema — no HTTP call is made. Uses `'name'` key (matching PostgreSQLConnector format):

```php
return [
    [
        'name'    => 'customers',
        'columns' => [
            ['name' => 'id',           'type' => 'integer',  'nullable' => false, 'default' => null],
            ['name' => 'email',        'type' => 'string',   'nullable' => false, 'default' => null],
            ['name' => 'first_name',   'type' => 'string',   'nullable' => true,  'default' => null],
            ['name' => 'last_name',    'type' => 'string',   'nullable' => true,  'default' => null],
            ['name' => 'username',     'type' => 'string',   'nullable' => false, 'default' => null],
            ['name' => 'date_created', 'type' => 'datetime', 'nullable' => true,  'default' => null],
            ['name' => 'date_modified','type' => 'datetime', 'nullable' => true,  'default' => null],
            ['name' => 'orders_count', 'type' => 'integer',  'nullable' => false, 'default' => 0],
            ['name' => 'total_spent',  'type' => 'string',   'nullable' => false, 'default' => '0.00'],
            // billing x10
            ['name' => 'billing_first_name',  'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_last_name',   'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_address_1',   'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_address_2',   'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_city',        'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_state',       'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_postcode',    'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_country',     'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_email',       'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'billing_phone',       'type' => 'string', 'nullable' => true, 'default' => null],
            // shipping x8
            ['name' => 'shipping_first_name', 'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'shipping_last_name',  'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'shipping_address_1',  'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'shipping_address_2',  'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'shipping_city',       'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'shipping_state',      'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'shipping_postcode',   'type' => 'string', 'nullable' => true, 'default' => null],
            ['name' => 'shipping_country',    'type' => 'string', 'nullable' => true, 'default' => null],
        ],
    ],
];
```

### `extractData(array $credentials, string $query, int $batchSize = 1000): Generator`

`$query` is accepted and **silently discarded** — no validation, no exception. Customers is the only resource.

**Algorithm:**
```
page = 1
loop:
    GET {store_url}/wp-json/wc/v3/customers?page={page}&per_page={batchSize}
    if not successful → throw Exception("WooCommerce extraction failed: HTTP {status}")
    data = response JSON (array of customer objects)
    rows = array_map(flattenCustomer, data)
    if empty(rows) → stop            ← WooCommerce returns [] after last page
    yield rows
    if count(rows) < batchSize → stop ← partial page = last page
    page++
```

Both stop conditions are needed: empty-array catch handles the case where total count divides evenly into batchSize (one extra request, then stop); partial-page catch handles the normal uneven case without an extra request.

**`flattenCustomer(array $c): array`** — private method:
```php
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
```

**Yield shape:** Each yield is a flat array of associative arrays (one per customer), matching what `ExecuteSyncJob` expects: `[['id'=>1,'email'=>'a@b.com','billing_city'=>'London',...], ...]`

---

## UI Changes

### `sources/create.blade.php`

Add `store_url`, `consumer_key`, `consumer_secret` to the `credentials` object defaults inside `sourceForm()` Alpine function:
```js
credentials: {
    // existing PostgreSQL keys...
    host: '', port: '5432', database: '', username: '', password: '', sslmode: '',
    // WooCommerce keys:
    store_url: '', consumer_key: '', consumer_secret: '',
},
```

The WooCommerce section uses `x-model="credentials.store_url"` etc. — it binds to the **shared Alpine `credentials` object**.

**Critical:** The existing `<template x-for="(value, key) in credentials">` hidden-input loop is currently nested inside the `x-show="selectedType === 'postgresql'"` div. It must be **moved outside** that div (placed after the closing `</div>` of the PostgreSQL section, before the Test Connection button) so it serialises credentials for all connector types, not just PostgreSQL. Without this move, WooCommerce form submissions will have an empty `credentials` array and fail `SourceController::store()` validation.

Add a WooCommerce section (shown when `selectedType === 'woocommerce'`):
```html
<div x-show="selectedType === 'woocommerce'" x-cloak>
    <h3 class="text-lg font-medium text-gray-900 mb-4">WooCommerce Credentials</h3>
    <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700">Store URL</label>
        <input type="text" x-model="credentials.store_url" placeholder="https://myshop.com"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700">Consumer Key</label>
        <input type="text" x-model="credentials.consumer_key" placeholder="ck_…"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700">Consumer Secret</label>
        <input type="password" x-model="credentials.consumer_secret" placeholder="cs_…"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
</div>
```

### `sources/edit.blade.php`

Add a WooCommerce section using static `name="credentials[field]"` inputs (matching the existing PostgreSQL edit pattern). Credentials must be re-entered on edit (consistent with PostgreSQL password behaviour — the controller unconditionally overwrites stored credentials):

```html
<div x-show="selectedType === 'woocommerce'" x-cloak>
    <h3 class="text-lg font-medium text-gray-900 mb-4">WooCommerce Credentials</h3>
    <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700">Store URL</label>
        <input type="text" name="credentials[store_url]" placeholder="Enter new store URL to change"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700">Consumer Key</label>
        <input type="text" name="credentials[consumer_key]" placeholder="Enter new consumer key to change"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700">Consumer Secret</label>
        <input type="password" name="credentials[consumer_secret]" placeholder="Enter new consumer secret to change"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
</div>
```

---

## Testing

**File:** `tests/Unit/Connectors/WooCommerceConnectorTest.php`
**Namespace:** `Tests\Unit\Connectors`
**Extends:** `Tests\TestCase` (not `PHPUnit\Framework\TestCase`) — required to boot the Laravel application for `Http::fake()` to work.

Shared credentials fixture:
```php
protected array $credentials = [
    'store_url'       => 'https://myshop.com',
    'consumer_key'    => 'ck_test',
    'consumer_secret' => 'cs_test',
];
```

| Test | Fake setup | Assertion |
|---|---|---|
| `test_get_type_returns_woocommerce` | none | `assertEquals('woocommerce', $this->connector->getType())` |
| `test_get_required_credentials` | none | `assertEquals(['store_url','consumer_key','consumer_secret'], $connector->getRequiredCredentials())` |
| `test_test_connection_succeeds` | `Http::fake(['*' => Http::response([['id'=>1]], 200)])` | Returns `true`; `Http::assertSent(fn($req) => $req->hasHeader('Authorization', 'Basic '.base64_encode('ck_test:cs_test')))` |
| `test_test_connection_fails_on_non_2xx` | `Http::fake(['*' => Http::response([], 401)])` | `expectException(Exception::class)`; `expectExceptionMessageMatches('/HTTP 401/')` |
| `test_test_connection_fails_on_network_error` | `Http::fake(['*' => fn($req) => throw new \Illuminate\Http\Client\ConnectionException('refused')])` | `expectException(Exception::class)` |
| `test_extract_data_returns_generator` | `Http::fake(['*' => Http::sequence()->push([['id'=>1,...]], 200)->push([], 200)])` | `assertInstanceOf(Generator::class, $connector->extractData($credentials, ''))` |
| `test_extract_data_flattens_billing_and_shipping` | Fake one customer with nested `billing.city = 'London'` | Iterate generator, assert first row has `billing_city => 'London'` and no `billing` key |
| `test_extract_data_paginates_until_last_page` | `Http::sequence()->push([$c1,$c2], 200)->push([], 200)`, batchSize=2 | Exhaust generator, assert 2 requests sent (`Http::assertSentCount(2)`), total 1 batch with 2 rows |
| `test_extract_data_stops_on_partial_page` | `Http::fake(['*' => Http::response([$c1], 200)])`, batchSize=10 | 1 request only (`Http::assertSentCount(1)`), 1 batch with 1 row |
| `test_extract_data_stops_on_exact_full_last_page` | `Http::sequence()->push([$c1,$c2], 200)->push([], 200)`, batchSize=2 (same as paginates test, but explicitly validates the empty-array termination path) | assertSentCount(2), 1 yielded batch |
| `test_discover_schema_returns_customers_table` | none (no HTTP) | Returns array where `[0]['name'] === 'customers'` and `count([0]['columns']) === 27`; assert `billing_city` and `shipping_country` columns present |

**Pre-existing bug to fix:** `PostgreSQLConnectorTest` line 84 asserts `assertArrayHasKey('table_name', $firstTable)` but `PostgreSQLConnector::discoverSchema()` actually uses key `'name'`. Fix the assertion to `assertArrayHasKey('name', $firstTable)` as part of this work.

---

## Files

| File | Action |
|---|---|
| `app/Services/Connectors/Sources/WooCommerceConnector.php` | CREATE |
| `app/Services/Connectors/ConnectorFactory.php` | MODIFY — add `'woocommerce' => WooCommerceConnector::class` to `$sourceConnectors`; add `use` import |
| `resources/views/sources/create.blade.php` | MODIFY — add WooCommerce keys to `sourceForm()` credentials defaults; add WooCommerce `x-show` section |
| `resources/views/sources/edit.blade.php` | MODIFY — add WooCommerce static credentials section |
| `tests/Unit/Connectors/WooCommerceConnectorTest.php` | CREATE |
