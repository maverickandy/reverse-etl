<?php

namespace Tests\Unit\Connectors;

use App\Services\Connectors\Sources\PostgreSQLConnector;
use Tests\TestCase;

class PostgreSQLConnectorTest extends TestCase
{
    protected PostgreSQLConnector $connector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connector = new PostgreSQLConnector();
    }

    public function test_get_type_returns_postgresql(): void
    {
        $this->assertEquals('postgresql', $this->connector->getType());
    }

    public function test_get_required_credentials_returns_correct_fields(): void
    {
        $credentials = $this->connector->getRequiredCredentials();

        $this->assertIsArray($credentials);
        $this->assertContains('host', $credentials);
        $this->assertContains('port', $credentials);
        $this->assertContains('database', $credentials);
        $this->assertContains('username', $credentials);
        $this->assertContains('password', $credentials);
    }

    public function test_test_connection_succeeds_with_valid_credentials(): void
    {
        // Use the actual test database credentials
        $credentials = [
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'reverse_etl_test',
            'username' => config('database.connections.pgsql.username'),
            'password' => config('database.connections.pgsql.password') ?? '',
        ];

        $result = $this->connector->testConnection($credentials);

        $this->assertTrue($result);
    }

    public function test_test_connection_fails_with_invalid_credentials(): void
    {
        $this->expectException(\Exception::class);

        $credentials = [
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'nonexistent_database',
            'username' => 'invalid_user',
            'password' => 'invalid_password',
        ];

        $this->connector->testConnection($credentials);
    }

    public function test_discover_schema_returns_tables_and_columns(): void
    {
        $credentials = [
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'reverse_etl_test',
            'username' => config('database.connections.pgsql.username'),
            'password' => config('database.connections.pgsql.password') ?? '',
        ];

        $schema = $this->connector->discoverSchema($credentials);

        $this->assertIsArray($schema);

        // Schema should have the expected structure (even if empty)
        // If there are tables, check the structure
        if (!empty($schema)) {
            $firstTable = $schema[0];
            $this->assertArrayHasKey('name', $firstTable);
            $this->assertArrayHasKey('columns', $firstTable);
            $this->assertIsArray($firstTable['columns']);
        } else {
            // Empty schema is valid for a fresh database
            $this->assertEmpty($schema);
        }
    }

    public function test_extract_data_returns_generator(): void
    {
        $credentials = [
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'reverse_etl_test',
            'username' => config('database.connections.pgsql.username'),
            'password' => config('database.connections.pgsql.password') ?? '',
        ];

        // Simple query that will work on any PostgreSQL database
        $query = "SELECT 1 as id, 'test' as name";

        $generator = $this->connector->extractData($credentials, $query, 10);

        $this->assertInstanceOf(\Generator::class, $generator);

        // Get first batch
        foreach ($generator as $batch) {
            $this->assertIsArray($batch);
            $this->assertNotEmpty($batch);
            $this->assertArrayHasKey('id', $batch[0]);
            $this->assertArrayHasKey('name', $batch[0]);
            $this->assertEquals(1, $batch[0]['id']);
            $this->assertEquals('test', $batch[0]['name']);
            break; // Only test first batch
        }
    }

    public function test_extract_data_handles_large_datasets_in_batches(): void
    {
        $credentials = [
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'reverse_etl_test',
            'username' => config('database.connections.pgsql.username'),
            'password' => config('database.connections.pgsql.password') ?? '',
        ];

        // Generate multiple rows
        $query = "SELECT generate_series(1, 5) as id, 'test' as name";

        $batchSize = 2;
        $generator = $this->connector->extractData($credentials, $query, $batchSize);

        $totalRows = 0;
        $batchCount = 0;

        foreach ($generator as $batch) {
            $batchCount++;
            $totalRows += count($batch);
            $this->assertLessThanOrEqual($batchSize, count($batch));
        }

        $this->assertEquals(5, $totalRows);
        $this->assertGreaterThan(1, $batchCount); // Should have multiple batches
    }

    public function test_extract_data_fails_with_invalid_query(): void
    {
        $this->expectException(\Exception::class);

        $credentials = [
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'reverse_etl_test',
            'username' => config('database.connections.pgsql.username'),
            'password' => config('database.connections.pgsql.password') ?? '',
        ];

        $query = "SELECT * FROM nonexistent_table";

        $generator = $this->connector->extractData($credentials, $query);

        // Trigger the generator
        foreach ($generator as $batch) {
            // Should throw exception before reaching here
        }
    }
}
