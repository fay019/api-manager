<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Services\AuthenticationService;
use Closure;
use Illuminate\Http\Request;

class UniversalAuthentication
{
    public function __construct(private AuthenticationService $authService) {}

    public function handle(Request $request, Closure $next)
    {
        $rawKey = $request->header('X-API-KEY') ?? $request->bearerToken();

        if (! $rawKey) {
            return ApiResponse::error('UNAUTHORIZED', 'Missing API key', [], 401);
        }

        $key = $this->authService->authenticateApiKeyForIa($rawKey);

        if (! $key) {
            return ApiResponse::error('UNAUTHORIZED', 'Invalid API key', [], 401);
        }

        if (! $this->authService->isValidForIa($key)) {
            return ApiResponse::error('FORBIDDEN', 'API key not valid for IA', [], 403);
        }

        if (! $this->authService->verifyIp($key, $request->ip())) {
            return ApiResponse::error('IP_NOT_ALLOWED', 'Your IP is not whitelisted', [], 403);
        }

        if (! $this->authService->canAccessIaEndpoint($key, $request->path())) {
            return ApiResponse::error('ENDPOINT_NOT_ALLOWED', 'Endpoint not allowed', [], 403);
        }

        $request->merge([
            'authenticated_api_key' => $key,
            'authenticated_api_client' => $key->apiClient,
            'authenticated_client' => $key->apiClient->client,
        ]);

        return $next($request);
    }
}
