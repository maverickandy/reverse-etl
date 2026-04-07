<?php

namespace App\Services\Connectors\Contracts;

interface DestinationConnector
{
    /**
     * Test the connection with the provided credentials.
     *
     * @param array $credentials The connection credentials
     * @param array $config Additional configuration
     * @return bool True if connection successful, false otherwise
     * @throws \Exception If connection fails with details
     */
    public function testConnection(array $credentials, array $config = []): bool;

    /**
     * Load data to the destination.
     *
     * @param array $credentials The connection credentials
     * @param array $config Additional configuration
     * @param array $records Array of records to load
     * @param string $syncMode The sync mode (insert, upsert, update)
     * @return array Result with success/failure counts
     */
    public function loadData(
        array $credentials,
        array $config,
        array $records,
        string $syncMode = 'insert'
    ): array;

    /**
     * Get the connector type identifier.
     *
     * @return string The connector type (e.g., 'webhook', 'salesforce')
     */
    public function getType(): string;

    /**
     * Get the supported sync modes for this connector.
     *
     * @return array Array of supported sync modes
     */
    public function getSupportedModes(): array;

    /**
     * Get the required credential fields for this connector.
     *
     * @return array Array of required field names
     */
    public function getRequiredCredentials(): array;

    /**
     * Get the required config fields for this connector.
     *
     * @return array Array of required config field names
     */
    public function getRequiredConfig(): array;
}
