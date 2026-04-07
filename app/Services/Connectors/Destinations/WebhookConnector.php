<?php

namespace App\Services\Connectors\Destinations;

use App\Services\Connectors\Contracts\DestinationConnector;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookConnector implements DestinationConnector
{
    /**
     * Test the webhook connection.
     */
    public function testConnection(array $credentials, array $config = []): bool
    {
        try {
            $url = $config['url'] ?? null;

            if (! $url) {
                throw new Exception('Webhook URL is required in config');
            }

            // Send a test POST request with a test payload
            $response = Http::timeout($credentials['timeout'] ?? 30)
                ->withHeaders($this->getHeaders($credentials, $config))
                ->post($url, [
                    'test' => true,
                    'message' => 'Connection test from Reverse ETL',
                    'timestamp' => now()->toIso8601String(),
                ]);

            // Consider 2xx responses as successful
            if (! $response->successful()) {
                throw new Exception("Webhook returned HTTP {$response->status()}");
            }

            return true;
        } catch (Exception $e) {
            throw new Exception("Webhook connection test failed: " . $e->getMessage());
        }
    }

    /**
     * Load data to the webhook destination.
     */
    public function loadData(
        array $credentials,
        array $config,
        array $records,
        string $syncMode = 'insert'
    ): array {
        $url = $config['url'] ?? null;

        if (! $url) {
            throw new Exception('Webhook URL is required in config');
        }

        $successCount = 0;
        $failureCount = 0;
        $errors = [];

        // Determine if we should send records individually or in batch
        $batchMode = $config['batch_mode'] ?? true;
        $maxRetries = $credentials['max_retries'] ?? 3;

        try {
            if ($batchMode) {
                // Send all records in one request
                $result = $this->sendBatch($url, $records, $credentials, $config, $maxRetries);
                $successCount = $result['success'] ? count($records) : 0;
                $failureCount = $result['success'] ? 0 : count($records);

                if (! $result['success']) {
                    $errors[] = $result['error'];
                }
            } else {
                // Send records one by one
                foreach ($records as $index => $record) {
                    $result = $this->sendSingle($url, $record, $credentials, $config, $maxRetries);

                    if ($result['success']) {
                        $successCount++;
                    } else {
                        $failureCount++;
                        $errors[] = "Record {$index}: " . $result['error'];
                    }
                }
            }
        } catch (Exception $e) {
            $failureCount = count($records);
            $errors[] = "Fatal error: " . $e->getMessage();
        }

        return [
            'success' => $successCount,
            'failed' => $failureCount,
            'errors' => $errors,
        ];
    }

    /**
     * Send a batch of records to the webhook.
     */
    protected function sendBatch(string $url, array $records, array $credentials, array $config, int $maxRetries): array
    {
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $response = Http::timeout($credentials['timeout'] ?? 30)
                    ->withHeaders($this->getHeaders($credentials, $config))
                    ->post($url, [
                        'records' => $records,
                        'sync_mode' => 'batch',
                        'count' => count($records),
                        'timestamp' => now()->toIso8601String(),
                    ]);

                if ($response->successful()) {
                    Log::info("Webhook batch sent successfully", [
                        'url' => $url,
                        'record_count' => count($records),
                    ]);

                    return ['success' => true];
                }

                $attempt++;

                if ($attempt < $maxRetries) {
                    // Exponential backoff
                    sleep(pow(2, $attempt));
                }
            } catch (Exception $e) {
                $attempt++;

                if ($attempt >= $maxRetries) {
                    return [
                        'success' => false,
                        'error' => $e->getMessage(),
                    ];
                }

                sleep(pow(2, $attempt));
            }
        }

        return [
            'success' => false,
            'error' => 'Max retries exceeded',
        ];
    }

    /**
     * Send a single record to the webhook.
     */
    protected function sendSingle(string $url, array $record, array $credentials, array $config, int $maxRetries): array
    {
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $response = Http::timeout($credentials['timeout'] ?? 30)
                    ->withHeaders($this->getHeaders($credentials, $config))
                    ->post($url, [
                        'record' => $record,
                        'sync_mode' => 'single',
                        'timestamp' => now()->toIso8601String(),
                    ]);

                if ($response->successful()) {
                    return ['success' => true];
                }

                $attempt++;

                if ($attempt < $maxRetries) {
                    sleep(pow(2, $attempt));
                }
            } catch (Exception $e) {
                $attempt++;

                if ($attempt >= $maxRetries) {
                    return [
                        'success' => false,
                        'error' => $e->getMessage(),
                    ];
                }

                sleep(pow(2, $attempt));
            }
        }

        return [
            'success' => false,
            'error' => 'Max retries exceeded',
        ];
    }

    /**
     * Get HTTP headers for the webhook request.
     */
    protected function getHeaders(array $credentials, array $config): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'User-Agent' => 'ReverseETL/1.0',
        ];

        // Add authentication header if provided
        if (isset($credentials['auth_type']) && isset($credentials['auth_value'])) {
            $authType = $credentials['auth_type'];
            $authValue = $credentials['auth_value'];

            switch ($authType) {
                case 'bearer':
                    $headers['Authorization'] = "Bearer {$authValue}";
                    break;
                case 'api_key':
                    $headers['X-API-Key'] = $authValue;
                    break;
                case 'basic':
                    $headers['Authorization'] = "Basic {$authValue}";
                    break;
            }
        }

        // Add custom headers from config
        if (isset($config['custom_headers']) && is_array($config['custom_headers'])) {
            $headers = array_merge($headers, $config['custom_headers']);
        }

        return $headers;
    }

    /**
     * Get the connector type identifier.
     */
    public function getType(): string
    {
        return 'webhook';
    }

    /**
     * Get the supported sync modes.
     */
    public function getSupportedModes(): array
    {
        return ['insert']; // Webhooks typically only support insert mode
    }

    /**
     * Get the required credential fields.
     */
    public function getRequiredCredentials(): array
    {
        return []; // Credentials are optional for webhooks
    }

    /**
     * Get the required config fields.
     */
    public function getRequiredConfig(): array
    {
        return ['url']; // URL is required in config
    }
}
