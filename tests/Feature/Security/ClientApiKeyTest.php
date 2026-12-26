<?php

namespace Tests\Feature\Security;

use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\Client;
use App\Services\ApiKeyService;
use Tests\TestCase;

class ClientApiKeyTest extends TestCase
{
    private function createClientKey(Client $client): array
    {
        $apiClient = ApiClient::factory()->create([
            'client_id' => $client->id,
            'type' => 'ia',
            'is_active' => true,
        ]);
        $generatedKey = app(ApiKeyService::class)->generateKey();

        $key = ApiKey::create([
            'api_client_id' => $apiClient->id,
            'name' => 'Portal key',
            'key_encrypted' => $generatedKey['encrypted'],
            'key_prefix' => $generatedKey['prefix'],
            'is_active' => true,
        ]);

        return [$key, $generatedKey['raw']];
    }

    public function test_a_client_can_retrieve_its_own_key(): void
    {
        $client = Client::factory()->active()->create();
        [$key, $rawKey] = $this->createClientKey($client);

        $this->actingAs($client, 'client')
            ->getJson('/client/api-keys/'.$key->id.'/key')
            ->assertOk()
            ->assertJson(['key' => $rawKey]);
    }

    public function test_a_client_cannot_retrieve_another_clients_key(): void
    {
        $owner = Client::factory()->active()->create();
        $otherClient = Client::factory()->active()->create();
        [$key] = $this->createClientKey($owner);

        $this->actingAs($otherClient, 'client')
            ->getJson('/client/api-keys/'.$key->id.'/key')
            ->assertNotFound();
    }
}
