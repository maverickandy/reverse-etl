<?php

namespace App\Services\Connectors\Sources;

use App\Services\Connectors\Contracts\SourceConnector;
use Exception;
use Generator;
use Illuminate\Support\Facades\Http;

class WooCommerceConnector implements SourceConnector
{
    /**
     * Get the connector type identifier.
     */
    public function getType(): string
    {
        return 'woocommerce';
    }

    /**
     * Get the required credential fields.
     */
    public function getRequiredCredentials(): array
    {
        return ['store_url', 'consumer_key', 'consumer_secret'];
    }

    /**
     * Test the connection with the provided credentials.
     */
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
        } catch (Exception $e) {
            throw new Exception('WooCommerce connection failed: ' . $e->getMessage());
        }

        if (! $response->successful()) {
            throw new Exception('WooCommerce connection failed: HTTP ' . $response->status());
        }

        return true;
    }

    /**
     * Discover the schema of the WooCommerce store.
     *
     * @note Credentials are not validated; the schema is static and does not require a live connection.
     */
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

    /**
     * Extract data from WooCommerce using paginated API requests.
     * Yields batches of records for memory efficiency.
     *
     * @param string $query Unused; WooCommerce exposes a single 'customers' endpoint
     */
    public function extractData(array $credentials, string $query, int $batchSize = 1000): Generator
    {
        $this->validateCredentials($credentials);

        $base    = $this->baseUrl($credentials);
        $timeout = (int) ($credentials['timeout'] ?? 30);
        $page    = 1;

        // $query is unused — customers is the only supported table for WooCommerce
        while (true) {
            $url = "{$base}/wp-json/wc/v3/customers?page={$page}&per_page={$batchSize}";

            try {
                $response = Http::withBasicAuth(
                    $credentials['consumer_key'],
                    $credentials['consumer_secret']
                )->timeout($timeout)->get($url);
            } catch (Exception $e) {
                throw new Exception('WooCommerce extraction failed: ' . $e->getMessage());
            }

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

    // -------------------------------------------------------------------------

    private function validateCredentials(array $credentials): void
    {
        foreach ($this->getRequiredCredentials() as $field) {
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
            'id'            => $c['id']            ?? null,
            'email'         => $c['email']         ?? null,
            'first_name'    => $c['first_name']    ?? null,
            'last_name'     => $c['last_name']      ?? null,
            'username'      => $c['username']       ?? null,
            'date_created'  => $c['date_created']  ?? null,
            'date_modified' => $c['date_modified'] ?? null,
            'orders_count'  => $c['orders_count']  ?? null,
            'total_spent'   => $c['total_spent']   ?? null,
            'billing_first_name'  => ($c['billing'] ?? [])['first_name']  ?? null,
            'billing_last_name'   => ($c['billing'] ?? [])['last_name']   ?? null,
            'billing_address_1'   => ($c['billing'] ?? [])['address_1']   ?? null,
            'billing_address_2'   => ($c['billing'] ?? [])['address_2']   ?? null,
            'billing_city'        => ($c['billing'] ?? [])['city']        ?? null,
            'billing_state'       => ($c['billing'] ?? [])['state']       ?? null,
            'billing_postcode'    => ($c['billing'] ?? [])['postcode']    ?? null,
            'billing_country'     => ($c['billing'] ?? [])['country']     ?? null,
            'billing_email'       => ($c['billing'] ?? [])['email']       ?? null,
            'billing_phone'       => ($c['billing'] ?? [])['phone']       ?? null,
            'shipping_first_name' => ($c['shipping'] ?? [])['first_name'] ?? null,
            'shipping_last_name'  => ($c['shipping'] ?? [])['last_name']  ?? null,
            'shipping_address_1'  => ($c['shipping'] ?? [])['address_1']  ?? null,
            'shipping_address_2'  => ($c['shipping'] ?? [])['address_2']  ?? null,
            'shipping_city'       => ($c['shipping'] ?? [])['city']       ?? null,
            'shipping_state'      => ($c['shipping'] ?? [])['state']      ?? null,
            'shipping_postcode'   => ($c['shipping'] ?? [])['postcode']   ?? null,
            'shipping_country'    => ($c['shipping'] ?? [])['country']    ?? null,
        ];
    }
}
