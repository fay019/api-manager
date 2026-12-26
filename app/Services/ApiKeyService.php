<?php

namespace App\Services;

use App\Models\ApiKey;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class ApiKeyService
{
    public function __construct(private ?AuthenticationService $authService = null) {}

    public function generateKey(): array
    {
        $rawKeyPart = Str::random(32);
        $prefix = 'apk_'.Str::random(4);
        $fullRawKey = "{$prefix}{$rawKeyPart}";
        $encrypted = Crypt::encryptString($fullRawKey);

        return [
            'raw' => $fullRawKey,
            'prefix' => $prefix,
            'encrypted' => $encrypted,
        ];
    }

    public function validateKey(string $rawKey): ?ApiKey
    {
        $authService = $this->authService ?? app(AuthenticationService::class);
        $key = $authService->authenticate($rawKey);

        return $key && $authService->isValid($key)
            ? $key
            : null;
    }
}
