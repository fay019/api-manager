<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Services\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UniversalAuthentication
{
    public function __construct(private AuthenticationService $authService) {}

    public function handle(Request $request, Closure $next, ?string $service = null): Response
    {
        $rawKey = $request->header('X-API-KEY') ?? $request->bearerToken();
        $key = $request->attributes->get('api_key');

        if (! $key) {
            if (! $rawKey) {
                return ApiResponse::error('UNAUTHORIZED', 'Missing API key', [], 401);
            }

            $key = $this->authService->authenticate($rawKey);

            if (! $key) {
                return ApiResponse::error('UNAUTHORIZED', 'Invalid API key', [], 401);
            }
        }

        if (! $this->authService->isValid($key)) {
            return ApiResponse::unauthorized('API key is inactive or expired');
        }

        if ($service !== null && ! $this->authService->isValidForService($key, $service)) {
            return ApiResponse::error('FORBIDDEN', 'API key is not valid for this service', [], 403);
        }

        if (! $this->authService->verifyIp($key, $request->ip())) {
            return ApiResponse::error('IP_NOT_ALLOWED', 'Your IP is not whitelisted', [], 403);
        }

        if (! $this->authService->canAccessEndpoint($key, $request->path())) {
            return ApiResponse::error('ENDPOINT_NOT_ALLOWED', 'Endpoint not allowed', [], 403);
        }

        $request->attributes->set('api_key', $key);
        $request->attributes->set('api_client', $key->apiClient);

        $request->merge([
            'authenticated_api_key' => $key,
            'authenticated_api_client' => $key->apiClient,
            'authenticated_client' => $key->apiClient->client,
        ]);

        return $next($request);
    }
}
