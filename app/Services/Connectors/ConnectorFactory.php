<?php

namespace App\Services\Connectors;

use App\Services\Connectors\Contracts\DestinationConnector;
use App\Services\Connectors\Contracts\SourceConnector;
use App\Services\Connectors\Destinations\WebhookConnector;
use App\Services\Connectors\Sources\PostgreSQLConnector;
use App\Services\Connectors\Sources\ShopifyConnector;
use App\Services\Connectors\Sources\WooCommerceConnector;
use InvalidArgumentException;

class ConnectorFactory
{
    /**
     * Registry of available source connectors.
     */
    protected array $sourceConnectors = [
        'postgresql'  => PostgreSQLConnector::class,
        'shopify'     => ShopifyConnector::class,
        'woocommerce' => WooCommerceConnector::class,
        // Future: 'snowflake' => SnowflakeConnector::class,
        // Future: 'bigquery' => BigQueryConnector::class,
        // Future: 'mysql' => MySQLConnector::class,
    ];

    /**
     * Registry of available destination connectors.
     */
    protected array $destinationConnectors = [
        'webhook' => WebhookConnector::class,
        // Future: 'salesforce' => SalesforceConnector::class,
        // Future: 'hubspot' => HubSpotConnector::class,
        // Future: 'klaviyo' => KlaviyoConnector::class,
    ];

    /**
     * Create a source connector instance.
     *
     * @param string $type The connector type
     * @return SourceConnector
     * @throws InvalidArgumentException If connector type not found
     */
    public function makeSource(string $type): SourceConnector
    {
        if (! isset($this->sourceConnectors[$type])) {
            throw new InvalidArgumentException("Unknown source connector type: {$type}");
        }

        $connectorClass = $this->sourceConnectors[$type];

        return new $connectorClass();
    }

    /**
     * Create a destination connector instance.
     *
     * @param string $type The connector type
     * @return DestinationConnector
     * @throws InvalidArgumentException If connector type not found
     */
    public function makeDestination(string $type): DestinationConnector
    {
        if (! isset($this->destinationConnectors[$type])) {
            throw new InvalidArgumentException("Unknown destination connector type: {$type}");
        }

        $connectorClass = $this->destinationConnectors[$type];

        return new $connectorClass();
    }

    /**
     * Get all available source connector types.
     *
     * @return array
     */
    public function getAvailableSourceTypes(): array
    {
        return array_keys($this->sourceConnectors);
    }

    /**
     * Get all available destination connector types.
     *
     * @return array
     */
    public function getAvailableDestinationTypes(): array
    {
        return array_keys($this->destinationConnectors);
    }
}
