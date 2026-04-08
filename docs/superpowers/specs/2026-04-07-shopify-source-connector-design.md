# Shopify Source Connector — Design Spec

**Date:** 2026-04-07
**Status:** Draft

---

## Overview

Add Shopify as a source connector for the rETL reverse-ETL platform. The connector extracts customer, order, and product data from a Shopify store via the Admin REST API and feeds them into the existing sync pipeline.

Scope: **6 tables** — `customers`, `customer_addresses`, `orders`, `order_line_items`, `products`, `product_variants`. Child tables are exploded from parent API responses (no extra API calls). Auth uses the private app / Admin API access token model (no OAuth flow).

---

## Architecture

Follows the existing `SourceConnector` interface pattern (same as `WooCommerceConnector`). Registered in `ConnectorFactory` under the key `'shopify'`. No changes to the sync engine, job, or data model pipeline are needed.

**HTTP client:** Uses `Illuminate\Support\Facades\Http` (consistent with other connectors; required for `Http::fake()` in tests).

**Type string:** `'shopify'` (lowercase). This exact string is returned by `getType()`, stored in `sources.type`, and must match the key in `ConnectorFactory::$sourceConnectors`.

**API version:** Pinned to `2024-01`. Hard-coded in the connector — not a credential field.

**`$query` parameter:** Used as the table name selector (e.g. `'orders'`). `extractData($creds, 'orders', $batchSize)` dispatches to the orders extraction method. An unrecognised table name throws `Exception("Unsupported Shopify table: {$query}")`.

---

## Credentials

`getRequiredCredentials()` returns: `['shop_domain', 'access_token']`

| Field | Type | Description |
|---|---|---|
| `shop_domain` | string | Shopify store domain, e.g. `myshop.myshopify.com` (no `https://`) |
| `access_token` | string | Admin API access token from a private app |

Optional:

| Field | Type | Default | Description |
|---|---|---|---|
| `timeout` | int | 30 | HTTP request timeout in seconds |

**`validateCredentials()` (private method):** Called at the top of both `testConnection()` and `extractData()`. Throws `Exception("Missing required credential: {field}")` if `shop_domain` or `access_token` is empty. Throws `Exception('Invalid shop_domain: must be a hostname without http://')` if `shop_domain` contains `://` (i.e. has a scheme).

**Base URL:** `https://{shop_domain}/admin/api/2024-01`

---

## Authentication

Every request includes the header:

```
X-Shopify-Access-Token: {access_token}
```

No Basic auth. No OAuth. The `Http` facade call:

```php
Http::withHeaders(['X-Shopify-Access-Token' => $credentials['access_token']])
    ->timeout($timeout)
    ->get($url)
```

---

## testConnection

1. Call `validateCredentials($credentials)`
2. GET `{base_url}/shop.json`
3. If `$response->successful()` → return `true`
4. Else → throw `Exception('Shopify connection failed: HTTP ' . $response->status())`
5. Catch `Exception $e` (wraps ConnectionException) → throw `Exception('Shopify connection failed: ' . $e->getMessage())`

**Important:** The non-2xx throw must be placed OUTSIDE the try/catch to avoid double-prefixing the message (same pattern as WooCommerceConnector).

---

## discoverSchema

Returns a static array of 6 table definitions. No API call is made. `$credentials` parameter is not validated.

**Array structure** (follows WooCommerceConnector exactly):

```php
[
    [
        'name'    => 'customers',
        'columns' => [
            ['name' => 'id', 'type' => 'integer', 'nullable' => false, 'default' => null],
            // ...
        ],
    ],
    // ...
]
```

Every column entry must include `name`, `type`, `nullable`, and `default` keys.

### customers (12 columns)

| Column | Type | Nullable | Default |
|---|---|---|---|
| `id` | integer | false | null |
| `email` | string | true | null |
| `first_name` | string | true | null |
| `last_name` | string | true | null |
| `phone` | string | true | null |
| `state` | string | true | null |
| `orders_count` | integer | false | 0 |
| `total_spent` | string | false | '0.00' |
| `tags` | string | true | null |
| `verified_email` | boolean | false | false |
| `created_at` | datetime | true | null |
| `updated_at` | datetime | true | null |

### customer_addresses (10 columns)

| Column | Type | Nullable | Default |
|---|---|---|---|
| `id` | integer | false | null |
| `customer_id` | integer | false | null |
| `address1` | string | true | null |
| `address2` | string | true | null |
| `city` | string | true | null |
| `province` | string | true | null |
| `country` | string | true | null |
| `zip` | string | true | null |
| `phone` | string | true | null |
| `default` | boolean | false | false |

### orders (13 columns)

| Column | Type | Nullable | Default |
|---|---|---|---|
| `id` | integer | false | null |
| `email` | string | true | null |
| `financial_status` | string | true | null |
| `fulfillment_status` | string | true | null |
| `total_price` | string | false | '0.00' |
| `subtotal_price` | string | false | '0.00' |
| `total_tax` | string | false | '0.00' |
| `currency` | string | false | null |
| `customer_id` | integer | true | null |
| `created_at` | datetime | true | null |
| `updated_at` | datetime | true | null |
| `cancelled_at` | datetime | true | null |
| `tags` | string | true | null |

### order_line_items (9 columns)

| Column | Type | Nullable | Default |
|---|---|---|---|
| `id` | integer | false | null |
| `order_id` | integer | false | null |
| `product_id` | integer | true | null |
| `variant_id` | integer | true | null |
| `title` | string | false | null |
| `sku` | string | true | null |
| `quantity` | integer | false | 0 |
| `price` | string | false | '0.00' |
| `total_discount` | string | false | '0.00' |

### products (9 columns)

| Column | Type | Nullable | Default |
|---|---|---|---|
| `id` | integer | false | null |
| `title` | string | false | null |
| `vendor` | string | true | null |
| `product_type` | string | true | null |
| `status` | string | false | null |
| `tags` | string | true | null |
| `published_at` | datetime | true | null |
| `created_at` | datetime | true | null |
| `updated_at` | datetime | true | null |

### product_variants (10 columns)

| Column | Type | Nullable | Default |
|---|---|---|---|
| `id` | integer | false | null |
| `product_id` | integer | false | null |
| `title` | string | false | null |
| `sku` | string | true | null |
| `price` | string | false | '0.00' |
| `compare_at_price` | string | true | null |
| `inventory_quantity` | integer | false | 0 |
| `option1` | string | true | null |
| `option2` | string | true | null |
| `option3` | string | true | null |

---

## extractData

### batchSize cap

Shopify's Admin REST API enforces a maximum of **250 records per page**. The connector must clamp: `$limit = min($batchSize, 250)`. Use `$limit` (not `$batchSize`) in all API requests.

### Pagination

Shopify uses **cursor-based pagination** via the `Link` response header. When multiple link relations are present they appear as comma-separated entries on a single header line:

```
Link: <https://myshop.myshopify.com/admin/api/2024-01/orders.json?limit=250&page_info=prev123>; rel="previous", <https://myshop.myshopify.com/admin/api/2024-01/orders.json?limit=250&page_info=next456>; rel="next"
```

**Parsing strategy:**
1. Get the `Link` header string from the response
2. Split on `,` to get individual link entries
3. For each entry, check if it contains `rel="next"`
4. If found, extract `page_info` value with `/[?&]page_info=([^&>]+)/`

**Loop:**
1. First request: `GET {endpoint}?limit={$limit}` (plus any resource-specific params, e.g. `status=any`)
2. Parse `Link` header for `rel="next"` → extract `page_info` cursor
3. If cursor found: next request is `GET {endpoint}?limit={$limit}&page_info={cursor}` — **no other query params** (Shopify requirement)
4. Stop when no `rel="next"` entry in `Link` header

### Response unwrapping

Shopify wraps all results in a resource key: `{'customers': [...]}`, `{'orders': [...]}`, `{'products': [...]}`. Extract the array via `$response->json('customers')` (or `'orders'`, `'products'` as appropriate) — not `$response->json()` directly.

**`orders` endpoint requires `?status=any`** on the first request to include all order states (not just open). Subsequent requests use `page_info` only (no `status` param).

### Parent tables (customers, orders, products)

For each page:
- Extract the resource array using the resource key (see Response unwrapping above)
- If the extracted array is empty → stop (generator yields nothing for this table)
- Flatten each record using the appropriate private helper → yield the batch

**Flatten helpers (private methods):**
- `flattenCustomer(array $c): array` — maps top-level customer fields; all use `?? null`
- `flattenOrder(array $o): array` — maps top-level order fields; **`customer_id` is extracted from `$o['customer']['id'] ?? null`** (nested in Shopify API response, not top-level)
- `flattenProduct(array $p): array` — maps top-level product fields

### Child tables (customer_addresses, order_line_items, product_variants)

Fetch parent pages using the same pagination loop. For each parent record, explode children into a buffer. **After processing all pages, yield any remaining items in the buffer** (handles the case where total children < `$batchSize`). Yield intermediate buffer batches when buffer size reaches `$batchSize`.

Extraction paths:
- `customer_addresses`: from `$customer['addresses'] ?? []`; each address gets `customer_id` added: `$address['customer_id'] = $customer['id']`
- `order_line_items`: from `$order['line_items'] ?? []`; each line item gets `order_id` added: `$item['order_id'] = $order['id']`
- `product_variants`: from `$product['variants'] ?? []`; each variant gets `product_id` added: `$variant['product_id'] = $product['id']`

### Error handling

Non-2xx response at any point during extraction throws `Exception('Shopify extraction failed: HTTP {status}')`. `Exception` (including `ConnectionException`) is caught and re-thrown as `Exception('Shopify extraction failed: {message}')`.

**Note on rate limiting:** Shopify enforces a 2-requests/second REST bucket (40 request capacity). The connector does not implement retry-on-429 in this version. Large stores may hit rate limits; this is a known limitation for a future enhancement.

---

## Views

### sources/create.blade.php

Add a Shopify credentials section after the WooCommerce section:

```html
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
```

Add `shop_domain: ''` and `access_token: ''` to the `credentials` object in `sourceForm()`.

### sources/edit.blade.php

Add matching section with `x-show="selectedType === 'shopify'"`. Uses static `name="credentials[...]"` attributes. Include `value="{{ old('credentials.shop_domain', $source->credentials['shop_domain'] ?? '') }}"` on the shop_domain field. No `value` or `old()` on access_token (password field — not pre-filled for security).

---

## Tests

File: `tests/Unit/Connectors/ShopifyConnectorTest.php` — extends `Tests\TestCase`, uses `Http::fake()`.

Test cases (20 total):
1. `test_get_type_returns_shopify`
2. `test_get_required_credentials` — asserts `['shop_domain', 'access_token']`
3. `test_test_connection_succeeds`
4. `test_test_connection_fails_on_non_2xx` — asserts Exception with `/HTTP 401/`
5. `test_test_connection_fails_on_network_error`
6. `test_test_connection_throws_on_missing_credential`
7. `test_test_connection_throws_on_invalid_shop_domain` — passes `https://myshop.myshopify.com` (with scheme), expects Exception
8. `test_discover_schema_returns_six_tables` — asserts count=6, checks table names, column counts
9. `test_extract_customers_flattens_records` — verifies top-level fields mapped correctly
10. `test_extract_customer_addresses_explodes_from_customers` — verifies `customer_id` added to each address
11. `test_extract_orders_includes_status_any_param` — `Http::assertSent` checks `status=any` in first request URL
12. `test_extract_orders_customer_id_from_nested_customer` — verifies `customer_id = $order['customer']['id']`
13. `test_extract_order_line_items_explodes_from_orders` — verifies `order_id` added to each line item
14. `test_extract_products_flattens_records`
15. `test_extract_product_variants_explodes_from_products` — verifies `product_id` added to each variant
16. `test_extract_data_paginates_via_link_header` — two pages, Link header on first response
17. `test_extract_data_stops_when_no_next_link` — single page, no Link header
18. `test_extract_child_table_flushes_remaining_buffer` — batchSize=10, 3 children total → 1 batch of 3 yielded after last page
19. `test_extract_data_throws_on_unsupported_table`
20. `test_extract_data_throws_on_non_2xx`

**Link header pagination test pattern:**

```php
Http::fake([
    '*' => Http::sequence()
        ->push(
            ['customers' => [$customer1, $customer2]],
            200,
            ['Link' => '<https://myshop.myshopify.com/admin/api/2024-01/customers.json?limit=2&page_info=abc>; rel="next"']
        )
        ->push(['customers' => [$customer3]], 200, []), // no Link header = last page
]);
```

---

## File Map

| File | Action |
|---|---|
| `app/Services/Connectors/Sources/ShopifyConnector.php` | CREATE |
| `app/Services/Connectors/ConnectorFactory.php` | MODIFY — add `'shopify'` entry |
| `tests/Unit/Connectors/ShopifyConnectorTest.php` | CREATE |
| `resources/views/sources/create.blade.php` | MODIFY — add Shopify section + credentials keys |
| `resources/views/sources/edit.blade.php` | MODIFY — add Shopify static section |
