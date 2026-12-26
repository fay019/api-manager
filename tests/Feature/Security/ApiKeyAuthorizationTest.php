<?php

namespace Tests\Feature\Security;

use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Models\ApiService;
use App\Services\ApiKeyService;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiKeyAuthorizationTest extends TestCase
{
    private function createApiKey(array $clientAttributes = [], array $keyAttributes = []): array
    {
        $client = ApiClient::factory()->create(array_merge([
            'type' => 'ia',
            'is_active' => true,
            'allowed_origins' => [],
            'allowed_endpoints' => null,
            'rate_limit_per_minute' => 1000,
            'monthly_quota' => null,
        ], $clientAttributes));

        $generatedKey = app(ApiKeyService::class)->generateKey();

        $key = ApiKey::create(array_merge([
            'api_client_id' => $client->id,
            'name' => 'Audit key '.Str::random(6),
            'key_encrypted' => $generatedKey['encrypted'],
            'key_prefix' => $generatedKey['prefix'],
            'is_active' => true,
            'starts_at' => now()->subMinute(),
            'expires_at' => now()->addHour(),
            'type' => 'api_key',
            'ip_whitelist' => null,
            'allowed_endpoints' => null,
        ], $keyAttributes));

        return [$client, $key, $generatedKey['raw']];
    }

    public function test_missing_api_key_is_rejected_and_logged(): void
    {
        $this->getJson('/api/v1/ai/models')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHORIZED');

        $log = ApiRequestLog::query()->firstOrFail();

        $this->assertSame(401, $log->status_code);
        $this->assertSame('api/v1/ai/models', $log->path);
        $this->assertNull($log->api_client_id);
    }

    public function test_invalid_and_inactive_keys_are_rejected(): void
    {
        $this->withHeader('X-API-KEY', 'apk_invalid')
            ->getJson('/api/v1/ai/models')
            ->assertUnauthorized();

        [, , $rawKey] = $this->createApiKey(keyAttributes: ['is_active' => false]);

        $this->withHeader('X-API-KEY', $rawKey)
            ->getJson('/api/v1/ai/models')
            ->assertUnauthorized();
    }

    public function test_expired_and_not_yet_active_keys_are_rejected(): void
    {
        [, , $expiredKey] = $this->createApiKey(keyAttributes: ['expires_at' => now()->subMinute()]);

        $this->withHeader('X-API-KEY', $expiredKey)
            ->getJson('/api/v1/ai/models')
            ->assertUnauthorized();

        [, , $futureKey] = $this->createApiKey(keyAttributes: ['starts_at' => now()->addHour()]);

        $this->withHeader('X-API-KEY', $futureKey)
            ->getJson('/api/v1/ai/models')
            ->assertUnauthorized();
    }

    public function test_inactive_api_client_is_rejected(): void
    {
        [, , $rawKey] = $this->createApiKey(clientAttributes: ['is_active' => false]);

        $this->withHeader('X-API-KEY', $rawKey)
            ->getJson('/api/v1/ai/models')
            ->assertUnauthorized();
    }

    public function test_an_ip_whitelist_is_enforced_and_accepts_cidr_ranges(): void
    {
        [, , $rawKey] = $this->createApiKey(keyAttributes: [
            'ip_whitelist' => ['203.0.113.0/24'],
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.23'])
            ->withHeader('X-API-KEY', $rawKey)
            ->getJson('/api/v1/ai/models')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'IP_NOT_ALLOWED');

        [, , $allowedCidrKey] = $this->createApiKey(keyAttributes: [
            'ip_whitelist' => ['198.51.100.0/24'],
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.23'])
            ->withHeader('X-API-KEY', $allowedCidrKey)
            ->getJson('/api/v1/ai/models')
            ->assertStatus(503);
    }

    public function test_endpoint_restrictions_are_enforced_for_keys_and_wildcards(): void
    {
        [, , $restrictedKey] = $this->createApiKey(keyAttributes: [
            'allowed_endpoints' => ['api/v1/ai/generate'],
        ]);

        $this->withHeader('X-API-KEY', $restrictedKey)
            ->getJson('/api/v1/ai/models')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'ENDPOINT_NOT_ALLOWED');

        [, , $wildcardKey] = $this->createApiKey(keyAttributes: [
            'allowed_endpoints' => ['api/v1/ai/*'],
        ]);

        $this->withHeader('X-API-KEY', $wildcardKey)
            ->getJson('/api/v1/ai/models')
            ->assertStatus(503);
    }

    public function test_client_endpoint_restrictions_are_enforced(): void
    {
        [, , $rawKey] = $this->createApiKey(clientAttributes: [
            'allowed_endpoints' => ['api/v1/ai/generate'],
        ]);

        $this->withHeader('X-API-KEY', $rawKey)
            ->getJson('/api/v1/ai/models')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'ENDPOINT_NOT_ALLOWED');
    }

    public function test_a_key_cannot_access_a_different_service_type(): void
    {
        [, , $rawKey] = $this->createApiKey(clientAttributes: ['type' => 'payment']);

        $this->withHeader('X-API-KEY', $rawKey)
            ->getJson('/api/v1/ai/models')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_a_disabled_service_definition_blocks_access(): void
    {
        ApiService::create([
            'key' => 'ia',
            'name' => 'IA Service',
            'label' => 'IA Service',
            'is_active' => false,
        ]);

        [, , $rawKey] = $this->createApiKey();

        $this->withHeader('X-API-KEY', $rawKey)
            ->getJson('/api/v1/ai/models')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_monthly_quota_is_enforced(): void
    {
        [$client, , $rawKey] = $this->createApiKey(clientAttributes: ['monthly_quota' => 1]);

        ApiRequestLog::create([
            'api_client_id' => $client->id,
            'method' => 'GET',
            'path' => 'api/v1/ai/models',
            'status_code' => 200,
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->withHeader('X-API-KEY', $rawKey)
            ->getJson('/api/v1/ai/models')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'QUOTA_EXCEEDED');
    }

    public function test_malformed_client_timestamp_does_not_prevent_an_access_denial_from_being_logged(): void
    {
        [, , $rawKey] = $this->createApiKey(keyAttributes: [
            'allowed_endpoints' => ['api/v1/ai/generate'],
        ]);

        $this->withHeader('X-API-KEY', $rawKey)
            ->withHeader('X-Request-Time', 'not-a-timestamp')
            ->getJson('/api/v1/ai/models')
            ->assertForbidden();

        $log = ApiRequestLog::query()->firstOrFail();

        $this->assertSame(403, $log->status_code);
        $this->assertNull($log->client_request_time);
    }
}
