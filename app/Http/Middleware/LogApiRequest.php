<?php

namespace App\Http\Middleware;

use App\Models\ApiRequestLog;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class LogApiRequest
{
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);
        $response = $next($request);
        $duration = (int) ((microtime(true) - $startTime) * 1000);

        // Log request asynchronously
        $this->logRequest($request, $response, $duration);

        return $response;
    }

    private function logRequest(Request $request, $response, int $durationMs): void
    {
        try {
            // Support both old and new attribute names
            $apiClient = $request->attributes->get('api_client') ?? $request->attributes->get('authenticated_api_client');
            $apiKey = $request->attributes->get('api_key') ?? $request->attributes->get('authenticated_api_key');
            $client = $request->attributes->get('authenticated_client');

            // Origin/Referer dépend du client, pas toujours présent. Fallback: Origin > Referer > x-site-domain
            $origin = $request->header('Origin');
            $referer = $request->header('Referer');
            $xSiteDomain = $request->header('X-Site-Domain');

            // Client custom headers
            $siteName = $request->header('X-Site-Name');
            $pagePath = $request->header('X-Site-Page');
            $fullUrl = $request->header('X-Site-Full-Url');
            $clientRequestTime = $request->header('X-Request-Time');
            $clientUserAgent = $request->header('X-User-Agent');

            $ip = $request->ip();
            $hostname = null;
            if ($ip) {
                $hostname = gethostbyaddr($ip);
                if ($hostname === $ip) {
                    $hostname = null;
                }
            }

            // Extract domain from Origin, Referer, or X-Site-Domain header
            $domain = $this->extractDomain($origin ?? $referer) ?? $xSiteDomain;

            $isError = $response->status() >= 400;
            $requestSize = strlen($request->getContent());
            $responseContent = $response->getContent();
            $responseSize = is_string($responseContent) ? strlen($responseContent) : 0;

            ApiRequestLog::create([
                'api_client_id' => $apiClient?->id,
                'api_key_id' => $apiKey?->id,
                'client_id' => $client?->id,
                'method' => $request->method(),
                'path' => $request->path(),
                'service' => $apiClient?->type,
                'endpoint' => $request->path(),
                'status_code' => $response->status(),
                'ip' => $ip,
                'hostname' => $hostname,
                'domain' => $domain,
                'site_name' => $siteName,
                'page_path' => $pagePath,
                'full_url' => $fullUrl,
                'client_request_time' => $clientRequestTime ? Carbon::createFromTimestamp($clientRequestTime) : null,
                'client_user_agent' => $clientUserAgent,
                'user_agent' => $request->header('User-Agent'),
                'origin' => $origin ?? $referer,
                'referer' => $referer,
                'duration_ms' => $durationMs,
                'request_size' => $requestSize,
                'response_size' => $responseSize,
                'error_message' => $isError ? "HTTP {$response->status()}" : null,
                'cached' => false,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Silently fail - don't let logging break the response
            \Log::error('Failed to log API request', ['exception' => $e]);
        }
    }

    private function extractDomain(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parsed = parse_url($url);

        return $parsed['host'] ?? null;
    }
}
