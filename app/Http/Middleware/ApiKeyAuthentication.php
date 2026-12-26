<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Services\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyAuthentication
{
    public function __construct(private AuthenticationService $authService) {}

    public function handle(Request $request, Closure $next, bool $required = false): Response
    {
        $apiKey = null;
        $apiClient = null;

        $keyHeader = $request->header('X-API-KEY');

        if ($keyHeader) {
            $key = $this->authService->authenticate($keyHeader);

            if (! $key || ! $this->authService->isValid($key)) {
                return ApiResponse::unauthorized('Invalid or inactive API key');
            }

            $apiKey = $key;
            $apiClient = $key->apiClient;
            $key->update(['last_used_at' => now()]);
        } elseif ($required) {
            return ApiResponse::unauthorized('API key is required');
        }

        $request->attributes->set('api_key', $apiKey);
        $request->attributes->set('api_client', $apiClient);

        return $next($request);
    }
}
