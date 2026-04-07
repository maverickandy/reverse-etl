<?php

namespace Tests\Unit;

use App\Models\Destination;
use App\Models\Source;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CredentialEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_source_credentials_are_encrypted_in_database(): void
    {
        $credentials = [
            'host' => 'secret-host.com',
            'port' => '5432',
            'database' => 'secret_db',
            'username' => 'secret_user',
            'password' => 'super_secret_password',
        ];

        $source = Source::factory()->create([
            'name' => 'Test Source',
            'type' => 'postgresql',
            'credentials' => $credentials,
        ]);

        // Get raw value from database
        $rawValue = DB::table('sources')
            ->where('id', $source->id)
            ->value('credentials');

        // Raw value should be encrypted string, not JSON
        $this->assertIsString($rawValue);
        $this->assertStringNotContainsString('secret-host.com', $rawValue);
        $this->assertStringNotContainsString('super_secret_password', $rawValue);

        // Verify we can decrypt it
        $decrypted = json_decode(Crypt::decryptString($rawValue), true);
        $this->assertEquals($credentials, $decrypted);
    }

    public function test_source_credentials_are_decrypted_on_access(): void
    {
        $credentials = [
            'host' => 'example.com',
            'username' => 'testuser',
            'password' => 'testpass',
        ];

        $source = Source::factory()->create([
            'credentials' => $credentials,
        ]);

        // Refresh from database
        $source = Source::find($source->id);

        // Credentials should be decrypted automatically
        $this->assertIsArray($source->credentials);
        $this->assertEquals($credentials, $source->credentials);
    }

    public function test_destination_credentials_are_encrypted_in_database(): void
    {
        $credentials = [
            'auth_type' => 'bearer',
            'auth_value' => 'super_secret_token_12345',
            'timeout' => 30,
            'max_retries' => 3,
        ];

        $destination = Destination::factory()->create([
            'credentials' => $credentials,
        ]);

        // Get raw value from database
        $rawValue = DB::table('destinations')
            ->where('id', $destination->id)
            ->value('credentials');

        // Should not contain plain text
        $this->assertStringNotContainsString('super_secret_token_12345', $rawValue);

        // Verify we can decrypt it
        $decrypted = json_decode(Crypt::decryptString($rawValue), true);
        $this->assertEquals($credentials, $decrypted);
    }

    public function test_destination_credentials_are_decrypted_on_access(): void
    {
        $credentials = [
            'auth_type' => 'api_key',
            'auth_value' => 'my_api_key',
        ];

        $destination = Destination::factory()->create([
            'credentials' => $credentials,
        ]);

        $destination = Destination::find($destination->id);

        $this->assertIsArray($destination->credentials);
        $this->assertEquals($credentials, $destination->credentials);
    }

    public function test_empty_credentials_are_handled_correctly(): void
    {
        $source = Source::factory()->create([
            'credentials' => [],
        ]);

        $source = Source::find($source->id);

        $this->assertIsArray($source->credentials);
        $this->assertEmpty($source->credentials);
    }

    public function test_credentials_are_not_visible_in_json(): void
    {
        $credentials = [
            'password' => 'secret_password',
        ];

        $source = Source::factory()->create([
            'credentials' => $credentials,
        ]);

        $json = $source->toJson();

        // Credentials should not appear in JSON output
        $this->assertStringNotContainsString('credentials', $json);
        $this->assertStringNotContainsString('secret_password', $json);
    }

    public function test_updating_credentials_maintains_encryption(): void
    {
        $source = Source::factory()->create([
            'credentials' => ['password' => 'old_password'],
        ]);

        // Update credentials
        $source->update([
            'credentials' => ['password' => 'new_password'],
        ]);

        // Refresh and check
        $source = Source::find($source->id);

        $this->assertEquals('new_password', $source->credentials['password']);

        // Verify still encrypted in database
        $rawValue = DB::table('sources')
            ->where('id', $source->id)
            ->value('credentials');

        $this->assertStringNotContainsString('new_password', $rawValue);
    }
}
