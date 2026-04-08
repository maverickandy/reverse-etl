<?php

namespace App\Services\Connectors\Sources;

use App\Services\Connectors\Contracts\SourceConnector;
use Exception;
use Generator;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ShopifyConnector implements SourceConnector
{
    private const API_VERSION = '2024-01';
    private const MAX_LIMIT   = 250;

    /**
     * Get the connector type identifier.
     */
    public function getType(): string
    {
        return 'shopify';
    }

    /**
     * Get the required credential fields.
     */
    public function getRequiredCredentials(): array
    {
        return ['shop_domain', 'access_token'];
    }

    /**
     * Test the connection with the provided credentials.
     */
    public function testConnection(array $credentials): bool
    {
        $this->validateCredentials($credentials);

        $url     = $this->baseUrl($credentials) . '/shop.json';
        $timeout = (int) ($credentials['timeout'] ?? 30);

        try {
            $response = $this->makeRequest($credentials, $url, $timeout);
        } catch (Exception $e) {
            throw new Exception('Shopify connection failed: ' . $e->getMessage());
        }

        if (! $response->successful()) {
            throw new Exception('Shopify connection failed: HTTP ' . $response->status());
        }

        return true;
    }

    /**
     * Discover the schema. Returns a static definition — no API call is made.
     *
     * @note Credentials are not validated; the schema is static and does not require a live connection.
     */
    public function discoverSchema(array $credentials): array
    {
        return [
            [
                'name'    => 'customers',
                'columns' => [
                    ['name' => 'id',             'type' => 'integer',  'nullable' => false, 'default' => null],
                    ['name' => 'email',          'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'first_name',     'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'last_name',      'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'phone',          'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'state',          'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'orders_count',   'type' => 'integer',  'nullable' => false, 'default' => 0],
                    ['name' => 'total_spent',    'type' => 'string',   'nullable' => false, 'default' => '0.00'],
                    ['name' => 'tags',           'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'verified_email', 'type' => 'boolean',  'nullable' => false, 'default' => false],
                    ['name' => 'created_at',     'type' => 'datetime', 'nullable' => true,  'default' => null],
                    ['name' => 'updated_at',     'type' => 'datetime', 'nullable' => true,  'default' => null],
                ],
            ],
            [
                'name'    => 'customer_addresses',
                'columns' => [
                    ['name' => 'id',          'type' => 'integer', 'nullable' => false, 'default' => null],
                    ['name' => 'customer_id', 'type' => 'integer', 'nullable' => false, 'default' => null],
                    ['name' => 'address1',    'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'address2',    'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'city',        'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'province',    'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'country',     'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'zip',         'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'phone',       'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'default',     'type' => 'boolean', 'nullable' => false, 'default' => false],
                ],
            ],
            [
                'name'    => 'orders',
                'columns' => [
                    ['name' => 'id',                 'type' => 'integer',  'nullable' => false, 'default' => null],
                    ['name' => 'email',              'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'financial_status',   'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'fulfillment_status', 'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'total_price',        'type' => 'string',   'nullable' => false, 'default' => '0.00'],
                    ['name' => 'subtotal_price',     'type' => 'string',   'nullable' => false, 'default' => '0.00'],
                    ['name' => 'total_tax',          'type' => 'string',   'nullable' => false, 'default' => '0.00'],
                    ['name' => 'currency',           'type' => 'string',   'nullable' => false, 'default' => null],
                    ['name' => 'customer_id',        'type' => 'integer',  'nullable' => true,  'default' => null],
                    ['name' => 'created_at',         'type' => 'datetime', 'nullable' => true,  'default' => null],
                    ['name' => 'updated_at',         'type' => 'datetime', 'nullable' => true,  'default' => null],
                    ['name' => 'cancelled_at',       'type' => 'datetime', 'nullable' => true,  'default' => null],
                    ['name' => 'tags',               'type' => 'string',   'nullable' => true,  'default' => null],
                ],
            ],
            [
                'name'    => 'order_line_items',
                'columns' => [
                    ['name' => 'id',             'type' => 'integer', 'nullable' => false, 'default' => null],
                    ['name' => 'order_id',       'type' => 'integer', 'nullable' => false, 'default' => null],
                    ['name' => 'product_id',     'type' => 'integer', 'nullable' => true,  'default' => null],
                    ['name' => 'variant_id',     'type' => 'integer', 'nullable' => true,  'default' => null],
                    ['name' => 'title',          'type' => 'string',  'nullable' => false, 'default' => null],
                    ['name' => 'sku',            'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'quantity',       'type' => 'integer', 'nullable' => false, 'default' => 0],
                    ['name' => 'price',          'type' => 'string',  'nullable' => false, 'default' => '0.00'],
                    ['name' => 'total_discount', 'type' => 'string',  'nullable' => false, 'default' => '0.00'],
                ],
            ],
            [
                'name'    => 'products',
                'columns' => [
                    ['name' => 'id',           'type' => 'integer',  'nullable' => false, 'default' => null],
                    ['name' => 'title',        'type' => 'string',   'nullable' => false, 'default' => null],
                    ['name' => 'vendor',       'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'product_type', 'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'status',       'type' => 'string',   'nullable' => false, 'default' => null],
                    ['name' => 'tags',         'type' => 'string',   'nullable' => true,  'default' => null],
                    ['name' => 'published_at', 'type' => 'datetime', 'nullable' => true,  'default' => null],
                    ['name' => 'created_at',   'type' => 'datetime', 'nullable' => true,  'default' => null],
                    ['name' => 'updated_at',   'type' => 'datetime', 'nullable' => true,  'default' => null],
                ],
            ],
            [
                'name'    => 'product_variants',
                'columns' => [
                    ['name' => 'id',                 'type' => 'integer', 'nullable' => false, 'default' => null],
                    ['name' => 'product_id',         'type' => 'integer', 'nullable' => false, 'default' => null],
                    ['name' => 'title',              'type' => 'string',  'nullable' => false, 'default' => null],
                    ['name' => 'sku',                'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'price',              'type' => 'string',  'nullable' => false, 'default' => '0.00'],
                    ['name' => 'compare_at_price',   'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'inventory_quantity', 'type' => 'integer', 'nullable' => false, 'default' => 0],
                    ['name' => 'option1',            'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'option2',            'type' => 'string',  'nullable' => true,  'default' => null],
                    ['name' => 'option3',            'type' => 'string',  'nullable' => true,  'default' => null],
                ],
            ],
        ];
    }

    /**
     * Extract data from Shopify, dispatching by table name ($query).
     *
     * @param string $query Table name: customers|customer_addresses|orders|order_line_items|products|product_variants
     */
    public function extractData(array $credentials, string $query, int $batchSize = 1000): Generator
    {
        $this->validateCredentials($credentials);

        $limit = min($batchSize, self::MAX_LIMIT);

        return match($query) {
            'customers'          => $this->extractCustomers($credentials, $limit),
            'customer_addresses' => $this->extractCustomerAddresses($credentials, $limit),
            'orders'             => $this->extractOrders($credentials, $limit),
            'order_line_items'   => $this->extractOrderLineItems($credentials, $limit),
            'products'           => $this->extractProducts($credentials, $limit),
            'product_variants'   => $this->extractProductVariants($credentials, $limit),
            default              => throw new Exception("Unsupported Shopify table: {$query}"),
        };
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Validate required credentials and shop_domain format.
     */
    private function validateCredentials(array $credentials): void
    {
        foreach ($this->getRequiredCredentials() as $field) {
            if (empty($credentials[$field])) {
                throw new Exception("Missing required credential: {$field}");
            }
        }

        if (str_contains($credentials['shop_domain'], '://')) {
            throw new Exception('Invalid shop_domain: must be a hostname without http://');
        }
    }

    /**
     * Build the base URL for all API requests.
     */
    private function baseUrl(array $credentials): string
    {
        return 'https://' . rtrim($credentials['shop_domain'], '/') . '/admin/api/' . self::API_VERSION;
    }

    /**
     * Execute a GET request with the Shopify access token header.
     */
    private function makeRequest(array $credentials, string $url, int $timeout): Response
    {
        return Http::withHeaders(['X-Shopify-Access-Token' => $credentials['access_token']])
            ->timeout($timeout)
            ->get($url);
    }

    /**
     * Parse the next-page cursor from a Shopify Link header.
     * Returns null when there is no rel="next" entry.
     */
    private function nextCursor(?string $linkHeader): ?string
    {
        if (! $linkHeader) {
            return null;
        }

        foreach (explode(',', $linkHeader) as $entry) {
            if (str_contains($entry, 'rel="next"')) {
                if (preg_match('/[?&]page_info=([^&>]+)/', $entry, $matches)) {
                    return $matches[1];
                }
            }
        }

        return null;
    }

    /**
     * Paginate through a Shopify endpoint, yielding one raw page array at a time.
     *
     * @param array  $firstPageParams Extra query params added ONLY to the first request (e.g. status=any).
     */
    private function paginatedRequest(
        array  $credentials,
        string $endpoint,
        int    $limit,
        string $resourceKey,
        array  $firstPageParams = []
    ): Generator {
        $timeout = (int) ($credentials['timeout'] ?? 30);
        $base    = $this->baseUrl($credentials);
        $params  = array_merge(['limit' => $limit], $firstPageParams);
        $url     = $base . $endpoint . '?' . http_build_query($params);

        while ($url) {
            try {
                $response = $this->makeRequest($credentials, $url, $timeout);
            } catch (Exception $e) {
                throw new Exception('Shopify extraction failed: ' . $e->getMessage());
            }

            if (! $response->successful()) {
                throw new Exception('Shopify extraction failed: HTTP ' . $response->status());
            }

            $items = $response->json($resourceKey) ?? [];

            if (empty($items)) {
                return;
            }

            yield $items;

            $cursor = $this->nextCursor($response->header('Link'));
            $url    = $cursor
                ? $base . $endpoint . '?limit=' . $limit . '&page_info=' . $cursor
                : null;
        }
    }

    private function extractCustomers(array $credentials, int $limit): Generator
    {
        foreach ($this->paginatedRequest($credentials, '/customers.json', $limit, 'customers') as $page) {
            yield array_map([$this, 'flattenCustomer'], $page);
        }
    }

    private function extractOrders(array $credentials, int $limit): Generator
    {
        foreach ($this->paginatedRequest($credentials, '/orders.json', $limit, 'orders', ['status' => 'any']) as $page) {
            yield array_map([$this, 'flattenOrder'], $page);
        }
    }

    private function extractProducts(array $credentials, int $limit): Generator
    {
        foreach ($this->paginatedRequest($credentials, '/products.json', $limit, 'products') as $page) {
            yield array_map([$this, 'flattenProduct'], $page);
        }
    }

    private function extractCustomerAddresses(array $credentials, int $limit): Generator
    {
        $buffer = [];

        foreach ($this->paginatedRequest($credentials, '/customers.json', $limit, 'customers') as $customers) {
            foreach ($customers as $customer) {
                foreach (($customer['addresses'] ?? []) as $address) {
                    $address['customer_id'] = $customer['id'];
                    $buffer[] = $this->flattenAddress($address);

                    if (count($buffer) >= $limit) {
                        yield $buffer;
                        $buffer = [];
                    }
                }
            }
        }

        if (! empty($buffer)) {
            yield $buffer;
        }
    }

    private function extractOrderLineItems(array $credentials, int $limit): Generator
    {
        $buffer = [];

        foreach ($this->paginatedRequest($credentials, '/orders.json', $limit, 'orders', ['status' => 'any']) as $orders) {
            foreach ($orders as $order) {
                foreach (($order['line_items'] ?? []) as $item) {
                    $item['order_id'] = $order['id'];
                    $buffer[] = $this->flattenLineItem($item);

                    if (count($buffer) >= $limit) {
                        yield $buffer;
                        $buffer = [];
                    }
                }
            }
        }

        if (! empty($buffer)) {
            yield $buffer;
        }
    }

    private function extractProductVariants(array $credentials, int $limit): Generator
    {
        $buffer = [];

        foreach ($this->paginatedRequest($credentials, '/products.json', $limit, 'products') as $products) {
            foreach ($products as $product) {
                foreach (($product['variants'] ?? []) as $variant) {
                    $variant['product_id'] = $product['id'];
                    $buffer[] = $this->flattenVariant($variant);

                    if (count($buffer) >= $limit) {
                        yield $buffer;
                        $buffer = [];
                    }
                }
            }
        }

        if (! empty($buffer)) {
            yield $buffer;
        }
    }

    private function flattenCustomer(array $c): array
    {
        return [
            'id'             => $c['id']             ?? null,
            'email'          => $c['email']          ?? null,
            'first_name'     => $c['first_name']     ?? null,
            'last_name'      => $c['last_name']      ?? null,
            'phone'          => $c['phone']          ?? null,
            'state'          => $c['state']          ?? null,
            'orders_count'   => $c['orders_count']   ?? 0,
            'total_spent'    => $c['total_spent']    ?? '0.00',
            'tags'           => $c['tags']           ?? null,
            'verified_email' => $c['verified_email'] ?? false,
            'created_at'     => $c['created_at']     ?? null,
            'updated_at'     => $c['updated_at']     ?? null,
        ];
    }

    private function flattenOrder(array $o): array
    {
        return [
            'id'                 => $o['id']                 ?? null,
            'email'              => $o['email']              ?? null,
            'financial_status'   => $o['financial_status']   ?? null,
            'fulfillment_status' => $o['fulfillment_status'] ?? null,
            'total_price'        => $o['total_price']        ?? '0.00',
            'subtotal_price'     => $o['subtotal_price']     ?? '0.00',
            'total_tax'          => $o['total_tax']          ?? '0.00',
            'currency'           => $o['currency']           ?? null,
            'customer_id'        => ($o['customer'] ?? [])['id'] ?? null,
            'created_at'         => $o['created_at']         ?? null,
            'updated_at'         => $o['updated_at']         ?? null,
            'cancelled_at'       => $o['cancelled_at']       ?? null,
            'tags'               => $o['tags']               ?? null,
        ];
    }

    private function flattenProduct(array $p): array
    {
        return [
            'id'           => $p['id']           ?? null,
            'title'        => $p['title']        ?? null,
            'vendor'       => $p['vendor']       ?? null,
            'product_type' => $p['product_type'] ?? null,
            'status'       => $p['status']       ?? null,
            'tags'         => $p['tags']         ?? null,
            'published_at' => $p['published_at'] ?? null,
            'created_at'   => $p['created_at']   ?? null,
            'updated_at'   => $p['updated_at']   ?? null,
        ];
    }

    private function flattenAddress(array $a): array
    {
        return [
            'id'          => $a['id']          ?? null,
            'customer_id' => $a['customer_id'] ?? null,
            'address1'    => $a['address1']    ?? null,
            'address2'    => $a['address2']    ?? null,
            'city'        => $a['city']        ?? null,
            'province'    => $a['province']    ?? null,
            'country'     => $a['country']     ?? null,
            'zip'         => $a['zip']         ?? null,
            'phone'       => $a['phone']       ?? null,
            'default'     => $a['default']     ?? false,
        ];
    }

    private function flattenLineItem(array $i): array
    {
        return [
            'id'             => $i['id']             ?? null,
            'order_id'       => $i['order_id']       ?? null,
            'product_id'     => $i['product_id']     ?? null,
            'variant_id'     => $i['variant_id']     ?? null,
            'title'          => $i['title']          ?? null,
            'sku'            => $i['sku']            ?? null,
            'quantity'       => $i['quantity']       ?? 0,
            'price'          => $i['price']          ?? '0.00',
            'total_discount' => $i['total_discount'] ?? '0.00',
        ];
    }

    private function flattenVariant(array $v): array
    {
        return [
            'id'                 => $v['id']                 ?? null,
            'product_id'        => $v['product_id']         ?? null,
            'title'              => $v['title']              ?? null,
            'sku'                => $v['sku']                ?? null,
            'price'              => $v['price']              ?? '0.00',
            'compare_at_price'   => $v['compare_at_price']   ?? null,
            'inventory_quantity' => $v['inventory_quantity'] ?? 0,
            'option1'            => $v['option1']            ?? null,
            'option2'            => $v['option2']            ?? null,
            'option3'            => $v['option3']            ?? null,
        ];
    }
}
