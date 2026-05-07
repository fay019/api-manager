<?php

namespace App\Services;

use App\Models\ApiKey;
use Illuminate\Support\Facades\Crypt;

class AuthenticationService
{
    public function authenticateApiKeyForIa(string $rawKey): ?ApiKey
    {
        $keyPrefix = substr($rawKey, 0, 8);

        $key = ApiKey::where('key_prefix', $keyPrefix)
            ->where('is_active', true)
            ->with(['apiClient', 'apiClient.client'])
            ->first();

        if (! $key) {
            return null;
        }

        try {
            $decrypted = Crypt::decryptString($key->key_encrypted);
            if ($decrypted === $rawKey) {
                return $key;
            }
        } catch (\Exception) {
            return null;
        }

        return null;
    }

    public function isValidForIa(ApiKey $key): bool
    {
        return $key->isValidForIa()
            && $key->apiClient->is_active
            && $key->apiClient->type === 'ia';
    }

    public function canAccessIaEndpoint(ApiKey $key, string $endpoint): bool
    {
        return $key->canAccessIaEndpoint($endpoint);
    }

    public function verifyIp(ApiKey $key, ?string $ip): bool
    {
        return $key->isIpAllowed($ip);
    }
}
