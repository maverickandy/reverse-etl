<?php

namespace App\Services\Connectors\Contracts;

use Generator;

interface SourceConnector
{
    /**
     * Test the connection with the provided credentials.
     *
     * @param array $credentials The connection credentials
     * @return bool True if connection successful, false otherwise
     * @throws \Exception If connection fails with details
     */
    public function testConnection(array $credentials): bool;

    /**
     * Discover the schema of the source (tables, columns, data types).
     *
     * @param array $credentials The connection credentials
     * @return array Schema information
     */
    public function discoverSchema(array $credentials): array;

    /**
     * Extract data from the source using a query.
     * Returns a generator for memory-efficient batch processing.
     *
     * @param array $credentials The connection credentials
     * @param string $query The SQL query to execute
     * @param int $batchSize Number of records per batch
     * @return Generator Yields batches of records
     */
    public function extractData(array $credentials, string $query, int $batchSize = 1000): Generator;

    /**
     * Get the connector type identifier.
     *
     * @return string The connector type (e.g., 'postgresql', 'snowflake')
     */
    public function getType(): string;

    /**
     * Get the required credential fields for this connector.
     *
     * @return array Array of required field names
     */
    public function getRequiredCredentials(): array;
}
