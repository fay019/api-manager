<?php

namespace App\Services;

use App\Models\ApiKey;
use App\Models\ApiService;
use Illuminate\Support\Facades\Crypt;

class AuthenticationService
{
    public function authenticate(string $rawKey): ?ApiKey
    {
        if ($rawKey === '' || strlen($rawKey) > 512) {
            return null;
        }

        $keyPrefix = substr($rawKey, 0, 8);

        $keys = ApiKey::query()
            ->where('key_prefix', $keyPrefix)
            ->with(['apiClient', 'apiClient.client'])
            ->get();

        foreach ($keys as $key) {
            try {
                $decrypted = Crypt::decryptString($key->key_encrypted);
                if (hash_equals($decrypted, $rawKey)) {
                    return $key;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    public function authenticateApiKeyForIa(string $rawKey): ?ApiKey
    {
        return $this->authenticate($rawKey);
    }

    public function isValid(ApiKey $key): bool
    {
        $key->loadMissing('apiClient');

        return $key->isValid();
    }

    public function isValidForService(ApiKey $key, string $service): bool
    {
        if (! $this->isValid($key) || $key->apiClient->type !== $service) {
            return false;
        }

        $definition = ApiService::query()->where('key', $service)->first();

        // Installations created before the dynamic service catalog must keep working.
        return $definition === null || $definition->is_active;
    }

    public function isValidForIa(ApiKey $key): bool
    {
        return $this->isValidForService($key, 'ia');
    }

    public function canAccessEndpoint(ApiKey $key, string $endpoint): bool
    {
        return $key->canAccessEndpoint($endpoint);
    }

    public function canAccessIaEndpoint(ApiKey $key, string $endpoint): bool
    {
        return $this->canAccessEndpoint($key, $endpoint);
    }

    public function verifyIp(ApiKey $key, ?string $ip): bool
    {
        return $key->isIpAllowed($ip);
    }
}
