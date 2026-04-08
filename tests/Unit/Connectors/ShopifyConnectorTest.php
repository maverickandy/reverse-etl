<?php

namespace Tests\Unit\Connectors;

use App\Services\Connectors\Sources\ShopifyConnector;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopifyConnectorTest extends TestCase
{
    protected ShopifyConnector $connector;

    protected array $credentials = [
        'shop_domain'  => 'myshop.myshopify.com',
        'access_token' => 'shpat_test123',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->connector = new ShopifyConnector();
    }

    // -----------------------------------------------------------------------
    // Fixture helpers
    // -----------------------------------------------------------------------

    protected function makeCustomer(int $id): array
    {
        return [
            'id' => $id, 'email' => "c{$id}@example.com",
            'first_name' => 'Test', 'last_name' => 'User',
            'phone' => '+1234567890', 'state' => 'enabled',
            'orders_count' => 2, 'total_spent' => '50.00',
            'tags' => 'vip', 'verified_email' => true,
            'created_at' => '2024-01-01T00:00:00+00:00',
            'updated_at' => '2024-01-02T00:00:00+00:00',
            'addresses' => [
                [
                    'id' => $id * 10, 'address1' => '1 Main St', 'address2' => null,
                    'city' => 'London', 'province' => 'England', 'country' => 'GB',
                    'zip' => 'EC1A', 'phone' => '+1234567890', 'default' => true,
                ],
            ],
        ];
    }

    protected function makeOrder(int $id): array
    {
        return [
            'id' => $id, 'email' => "c{$id}@example.com",
            'financial_status' => 'paid', 'fulfillment_status' => 'fulfilled',
            'total_price' => '99.99', 'subtotal_price' => '89.99',
            'total_tax' => '10.00', 'currency' => 'GBP',
            'customer' => ['id' => $id * 100],
            'created_at' => '2024-01-01T00:00:00+00:00',
            'updated_at' => '2024-01-02T00:00:00+00:00',
            'cancelled_at' => null, 'tags' => '',
            'line_items' => [
                [
                    'id' => $id * 1000, 'product_id' => 1, 'variant_id' => 2,
                    'title' => 'Widget', 'sku' => 'WGT-1', 'quantity' => 2,
                    'price' => '44.99', 'total_discount' => '0.00',
                ],
            ],
        ];
    }

    protected function makeProduct(int $id): array
    {
        return [
            'id' => $id, 'title' => "Product {$id}",
            'vendor' => 'Acme', 'product_type' => 'Widget',
            'status' => 'active', 'tags' => 'featured',
            'published_at' => '2024-01-01T00:00:00+00:00',
            'created_at'   => '2024-01-01T00:00:00+00:00',
            'updated_at'   => '2024-01-02T00:00:00+00:00',
            'variants' => [
                [
                    'id' => $id * 100, 'title' => 'Default',
                    'sku' => "SKU-{$id}", 'price' => '29.99',
                    'compare_at_price' => null, 'inventory_quantity' => 10,
                    'option1' => 'Default', 'option2' => null, 'option3' => null,
                ],
            ],
        ];
    }

    // -----------------------------------------------------------------------
    // Accessor tests
    // -----------------------------------------------------------------------

    public function test_get_type_returns_shopify(): void
    {
        $this->assertEquals('shopify', $this->connector->getType());
    }

    public function test_get_required_credentials(): void
    {
        $this->assertEquals(
            ['shop_domain', 'access_token'],
            $this->connector->getRequiredCredentials()
        );
    }

    // -----------------------------------------------------------------------
    // testConnection
    // -----------------------------------------------------------------------

    public function test_test_connection_succeeds(): void
    {
        Http::fake(['*' => Http::response(['shop' => ['id' => 1]], 200)]);

        $result = $this->connector->testConnection($this->credentials);

        $this->assertTrue($result);
        Http::assertSent(function ($request) {
            return $request->hasHeader('X-Shopify-Access-Token', 'shpat_test123')
                && str_contains($request->url(), '/shop.json');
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

    public function test_test_connection_throws_on_missing_credential(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/Missing required credential/');

        $this->connector->testConnection([
            'shop_domain'  => 'myshop.myshopify.com',
            'access_token' => '',
        ]);
    }

    public function test_test_connection_throws_on_invalid_shop_domain(): void
    {
        $this->expectException(\Exception::class);

        $this->connector->testConnection([
            'shop_domain'  => 'https://myshop.myshopify.com',
            'access_token' => 'shpat_test123',
        ]);
    }

    // -----------------------------------------------------------------------
    // discoverSchema
    // -----------------------------------------------------------------------

    public function test_discover_schema_returns_six_tables(): void
    {
        $schema = $this->connector->discoverSchema($this->credentials);

        $this->assertCount(6, $schema);

        $names = array_column($schema, 'name');
        $this->assertContains('customers', $names);
        $this->assertContains('customer_addresses', $names);
        $this->assertContains('orders', $names);
        $this->assertContains('order_line_items', $names);
        $this->assertContains('products', $names);
        $this->assertContains('product_variants', $names);

        $byName = array_column($schema, null, 'name');
        $this->assertCount(12, $byName['customers']['columns']);
        $this->assertCount(10, $byName['customer_addresses']['columns']);
        $this->assertCount(13, $byName['orders']['columns']);
        $this->assertCount(9,  $byName['order_line_items']['columns']);
        $this->assertCount(9,  $byName['products']['columns']);
        $this->assertCount(10, $byName['product_variants']['columns']);
    }

    // -----------------------------------------------------------------------
    // extractData — parent tables
    // -----------------------------------------------------------------------

    public function test_extract_customers_flattens_records(): void
    {
        Http::fake(['*' => Http::response(['customers' => [$this->makeCustomer(1)]], 200)]);

        $batches = iterator_to_array($this->connector->extractData($this->credentials, 'customers'));
        $row = $batches[0][0];

        $this->assertEquals(1, $row['id']);
        $this->assertEquals('c1@example.com', $row['email']);
        $this->assertArrayNotHasKey('addresses', $row);
    }

    public function test_extract_orders_includes_status_any_param(): void
    {
        Http::fake(['*' => Http::response(['orders' => [$this->makeOrder(1)]], 200)]);

        iterator_to_array($this->connector->extractData($this->credentials, 'orders'));

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'status=any');
        });
    }

    public function test_extract_orders_customer_id_from_nested_customer(): void
    {
        Http::fake(['*' => Http::response(['orders' => [$this->makeOrder(1)]], 200)]);

        $batches = iterator_to_array($this->connector->extractData($this->credentials, 'orders'));
        $row = $batches[0][0];

        $this->assertEquals(100, $row['customer_id']); // makeOrder(1): customer.id = 1 * 100
    }

    public function test_extract_products_flattens_records(): void
    {
        Http::fake(['*' => Http::response(['products' => [$this->makeProduct(1)]], 200)]);

        $batches = iterator_to_array($this->connector->extractData($this->credentials, 'products'));
        $row = $batches[0][0];

        $this->assertEquals(1, $row['id']);
        $this->assertEquals('Product 1', $row['title']);
        $this->assertArrayNotHasKey('variants', $row);
    }

    // -----------------------------------------------------------------------
    // extractData — child tables
    // -----------------------------------------------------------------------

    public function test_extract_customer_addresses_explodes_from_customers(): void
    {
        Http::fake(['*' => Http::response(['customers' => [$this->makeCustomer(1)]], 200)]);

        $batches = iterator_to_array($this->connector->extractData($this->credentials, 'customer_addresses'));
        $addr = $batches[0][0];

        $this->assertEquals(1, $addr['customer_id']);
        $this->assertEquals('London', $addr['city']);
    }

    public function test_extract_order_line_items_explodes_from_orders(): void
    {
        Http::fake(['*' => Http::response(['orders' => [$this->makeOrder(1)]], 200)]);

        $batches = iterator_to_array($this->connector->extractData($this->credentials, 'order_line_items'));
        $item = $batches[0][0];

        $this->assertEquals(1, $item['order_id']);
        $this->assertEquals('Widget', $item['title']);
    }

    public function test_extract_product_variants_explodes_from_products(): void
    {
        Http::fake(['*' => Http::response(['products' => [$this->makeProduct(1)]], 200)]);

        $batches = iterator_to_array($this->connector->extractData($this->credentials, 'product_variants'));
        $variant = $batches[0][0];

        $this->assertEquals(1, $variant['product_id']);
        $this->assertEquals('Default', $variant['title']);
    }

    // -----------------------------------------------------------------------
    // Pagination
    // -----------------------------------------------------------------------

    public function test_extract_data_paginates_via_link_header(): void
    {
        $base = 'https://myshop.myshopify.com/admin/api/2024-01';
        Http::fake([
            '*' => Http::sequence()
                ->push(
                    ['customers' => [$this->makeCustomer(1), $this->makeCustomer(2)]],
                    200,
                    ['Link' => "<{$base}/customers.json?limit=2&page_info=cursor123>; rel=\"next\""]
                )
                ->push(['customers' => [$this->makeCustomer(3)]], 200, []),
        ]);

        $batches = iterator_to_array(
            $this->connector->extractData($this->credentials, 'customers', 2)
        );

        Http::assertSentCount(2);
        $this->assertCount(2, $batches);
        $this->assertCount(2, $batches[0]);
        $this->assertCount(1, $batches[1]);
    }

    public function test_extract_data_stops_when_no_next_link(): void
    {
        Http::fake(['*' => Http::response(['customers' => [$this->makeCustomer(1)]], 200)]);

        $batches = iterator_to_array(
            $this->connector->extractData($this->credentials, 'customers')
        );

        Http::assertSentCount(1);
        $this->assertCount(1, $batches);
    }

    public function test_extract_child_table_flushes_remaining_buffer(): void
    {
        // batchSize=10, 1 address → remaining buffer flushed after last page
        Http::fake(['*' => Http::response(['customers' => [$this->makeCustomer(1)]], 200)]);

        $batches = iterator_to_array(
            $this->connector->extractData($this->credentials, 'customer_addresses', 10)
        );

        $this->assertCount(1, $batches);  // 1 batch (the remaining buffer)
        $this->assertCount(1, $batches[0]); // 1 address
    }

    // -----------------------------------------------------------------------
    // Error handling
    // -----------------------------------------------------------------------

    public function test_extract_data_throws_on_unsupported_table(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/Unsupported Shopify table/');

        // extractData is not a generator, so the exception fires immediately on call
        $this->connector->extractData($this->credentials, 'unsupported_table');
    }

    public function test_extract_data_throws_on_non_2xx(): void
    {
        Http::fake(['*' => Http::response([], 403)]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/HTTP 403/');

        iterator_to_array($this->connector->extractData($this->credentials, 'customers'));
    }
}
