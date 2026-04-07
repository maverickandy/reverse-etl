<?php

namespace Tests\Unit\Connectors;

use App\Services\Connectors\Destinations\WebhookConnector;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookConnectorTest extends TestCase
{
    protected WebhookConnector $connector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connector = new WebhookConnector();
    }

    public function test_get_type_returns_webhook(): void
    {
        $this->assertEquals('webhook', $this->connector->getType());
    }

    public function test_get_supported_modes_returns_insert(): void
    {
        $modes = $this->connector->getSupportedModes();

        $this->assertIsArray($modes);
        $this->assertContains('insert', $modes);
    }

    public function test_get_required_credentials_returns_empty_array(): void
    {
        $credentials = $this->connector->getRequiredCredentials();

        // Webhook credentials are optional
        $this->assertIsArray($credentials);
        $this->assertEmpty($credentials);
    }

    public function test_get_required_config_returns_url(): void
    {
        $config = $this->connector->getRequiredConfig();

        $this->assertIsArray($config);
        $this->assertContains('url', $config);
    }

    public function test_test_connection_succeeds_with_valid_webhook(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['status' => 'ok'], 200),
        ]);

        $credentials = [
            'auth_type' => '',
            'auth_value' => '',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
        ];

        $result = $this->connector->testConnection($credentials, $config);

        $this->assertTrue($result);
    }

    public function test_test_connection_fails_with_invalid_webhook(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response([], 500),
        ]);

        $credentials = [
            'auth_type' => '',
            'auth_value' => '',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
        ];

        $this->expectException(\Exception::class);

        $this->connector->testConnection($credentials, $config);
    }

    public function test_load_data_in_batch_mode(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['success' => true], 200),
        ]);

        $credentials = [
            'auth_type' => '',
            'auth_value' => '',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => true,
        ];

        $records = [
            ['id' => 1, 'name' => 'John'],
            ['id' => 2, 'name' => 'Jane'],
        ];

        $result = $this->connector->loadData($credentials, $config, $records, 'insert');

        $this->assertIsArray($result);
        $this->assertEquals(2, $result['success']);
        $this->assertEquals(0, $result['failed']);
        $this->assertEmpty($result['errors']);

        // Verify HTTP request was made
        Http::assertSent(function ($request) {
            return $request->url() === 'https://example.com/webhook' &&
                   count($request->data()['records']) === 2;
        });
    }

    public function test_load_data_in_single_mode(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['success' => true], 200),
        ]);

        $credentials = [
            'auth_type' => '',
            'auth_value' => '',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => false,
        ];

        $records = [
            ['id' => 1, 'name' => 'John'],
            ['id' => 2, 'name' => 'Jane'],
        ];

        $result = $this->connector->loadData($credentials, $config, $records, 'insert');

        $this->assertIsArray($result);
        $this->assertEquals(2, $result['success']);
        $this->assertEquals(0, $result['failed']);

        // Verify two separate HTTP requests were made
        Http::assertSentCount(2);
    }

    public function test_load_data_with_bearer_token(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['success' => true], 200),
        ]);

        $credentials = [
            'auth_type' => 'bearer',
            'auth_value' => 'test-token-123',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => true,
        ];

        $records = [['id' => 1, 'name' => 'John']];

        $this->connector->loadData($credentials, $config, $records, 'insert');

        // Verify Authorization header was set
        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization') &&
                   $request->header('Authorization')[0] === 'Bearer test-token-123';
        });
    }

    public function test_load_data_with_api_key(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['success' => true], 200),
        ]);

        $credentials = [
            'auth_type' => 'api_key',
            'auth_value' => 'api-key-456',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => true,
        ];

        $records = [['id' => 1, 'name' => 'John']];

        $this->connector->loadData($credentials, $config, $records, 'insert');

        // Verify X-API-Key header was set
        Http::assertSent(function ($request) {
            return $request->hasHeader('X-API-Key') &&
                   $request->header('X-API-Key')[0] === 'api-key-456';
        });
    }

    public function test_load_data_with_basic_auth(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['success' => true], 200),
        ]);

        $credentials = [
            'auth_type' => 'basic',
            'auth_value' => base64_encode('user:pass'),
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => true,
        ];

        $records = [['id' => 1, 'name' => 'John']];

        $this->connector->loadData($credentials, $config, $records, 'insert');

        // Verify Authorization header was set
        Http::assertSent(function ($request) {
            $expectedAuth = 'Basic ' . base64_encode('user:pass');
            return $request->hasHeader('Authorization') &&
                   $request->header('Authorization')[0] === $expectedAuth;
        });
    }

    public function test_load_data_retries_on_failure(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::sequence()
                ->push([], 500) // First attempt fails
                ->push([], 500) // Second attempt fails
                ->push(['success' => true], 200), // Third attempt succeeds
        ]);

        $credentials = [
            'auth_type' => '',
            'auth_value' => '',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => true,
        ];

        $records = [['id' => 1, 'name' => 'John']];

        $result = $this->connector->loadData($credentials, $config, $records, 'insert');

        $this->assertEquals(1, $result['success']);
        $this->assertEquals(0, $result['failed']);

        // Verify 3 requests were made
        Http::assertSentCount(3);
    }

    public function test_load_data_tracks_failures(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response([], 500),
        ]);

        $credentials = [
            'auth_type' => '',
            'auth_value' => '',
            'timeout' => 30,
            'max_retries' => 1, // Only 1 retry to speed up test
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => false,
        ];

        $records = [
            ['id' => 1, 'name' => 'John'],
            ['id' => 2, 'name' => 'Jane'],
        ];

        $result = $this->connector->loadData($credentials, $config, $records, 'insert');

        $this->assertEquals(0, $result['success']);
        $this->assertEquals(2, $result['failed']);
        $this->assertCount(2, $result['errors']);
    }

    public function test_load_data_with_custom_headers(): void
    {
        Http::fake([
            'https://example.com/webhook' => Http::response(['success' => true], 200),
        ]);

        $credentials = [
            'auth_type' => '',
            'auth_value' => '',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $config = [
            'url' => 'https://example.com/webhook',
            'batch_mode' => true,
            'custom_headers' => [
                'X-Custom-Header' => 'custom-value',
            ],
        ];

        $records = [['id' => 1, 'name' => 'John']];

        $this->connector->loadData($credentials, $config, $records, 'insert');

        // Verify custom header was set
        Http::assertSent(function ($request) {
            return $request->hasHeader('X-Custom-Header') &&
                   $request->header('X-Custom-Header')[0] === 'custom-value';
        });
    }
}
