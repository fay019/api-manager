<?php

namespace Database\Seeders;

use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use Illuminate\Database\Seeder;

class ApiKeySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production') || ! config('demo.enabled')) {
            $this->command?->warn('ApiKeySeeder ignored: demo data are disabled.');

            return;
        }

        $keyService = app(ApiKeyService::class);
        $clients = ApiClient::all();

        foreach ($clients as $client) {
            for ($i = 0; $i < rand(2, 4); $i++) {
                $generatedKey = $keyService->generateKey();
                $keyData = [
                    'api_client_id' => $client->id,
                    'name' => 'Demo API Key ' . ($i + 1),
                    'key_prefix' => $generatedKey['prefix'],
                    'key_encrypted' => $generatedKey['encrypted'],
                    'is_active' => true,
                    'starts_at' => now(),
                    'type' => 'api_key',
                    'ip_whitelist' => $i === 0 ? ['192.168.1.100', '10.0.0.0/8'] : null,
                    'allowed_endpoints' => $i === 1 ? ['api/v1/ai/generate'] : null,
                ];

                ApiKey::updateOrCreate(
                    ['api_client_id' => $client->id, 'name' => $keyData['name']],
                    $keyData,
                );
            }
        }
    }
}
