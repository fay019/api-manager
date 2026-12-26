<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\ApiRequestLog;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;

class ThrottleApiClient
{
    public function __construct(protected RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next)
    {
        $apiClient = $request->attributes->get('api_client');
        $apiKey = $request->attributes->get('api_key');

        if ($apiClient && $apiKey) {
            // Authenticated request - use client's rate limit
            $limit = (int) ($apiClient->rate_limit_per_minute ?: config('api.default_rate_limit', 60));
            $limit = max(1, $limit);
            $key = "api_client:{$apiClient->id}";

            $monthlyQuota = $apiClient->monthly_quota;

            if ($monthlyQuota !== null && (int) $monthlyQuota > 0) {
                $monthlyRequests = ApiRequestLog::query()
                    ->where('api_client_id', $apiClient->id)
                    ->where('created_at', '>=', now()->startOfMonth())
                    ->whereBetween('status_code', [200, 399])
                    ->count();

                if ($monthlyRequests >= (int) $monthlyQuota) {
                    return ApiResponse::error('QUOTA_EXCEEDED', 'Monthly quota exceeded', [], 429);
                }
            }
        } else {
            // Unauthenticated request - use strict limit per IP
            $limit = config('api.unauthenticated_rate_limit', 10);
            $key = 'api_ip:'.$request->ip();
        }

        if ($this->limiter->tooManyAttempts($key, $limit)) {
            $retryAfter = $this->limiter->availableIn($key);

            return ApiResponse::tooManyRequests('Rate limit exceeded')
                ->header('Retry-After', $retryAfter);
        }

        $this->limiter->hit($key, 60); // 60 second window

        $response = $next($request);

        return $response->header('X-RateLimit-Limit', $limit)
            ->header('X-RateLimit-Remaining', $limit - $this->limiter->attempts($key));
    }
}
