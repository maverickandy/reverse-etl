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

    public function test_test_connection_throws_on_invalid_store_url(): void
    {
        $this->expectException(\Exception::class);

        $this->connector->testConnection([
            'store_url'       => 'not-a-valid-url',
            'consumer_key'    => 'ck_test',
            'consumer_secret' => 'cs_test',
        ]);
    }

    public function test_test_connection_throws_on_missing_credential(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/Missing required credential/');

        $this->connector->testConnection([
            'store_url'       => 'https://myshop.com',
            'consumer_key'    => '',
            'consumer_secret' => 'cs_test',
        ]);
    }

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

    public function test_extract_data_yields_all_records_across_pages(): void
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
