<?php

namespace App\Http\Middleware;

use App\Models\ApiRequestLog;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            $this->logRequest($request, null, $this->durationInMilliseconds($startTime), $exception);

            throw $exception;
        }

        $this->logRequest($request, $response, $this->durationInMilliseconds($startTime));

        return $response;
    }

    private function durationInMilliseconds(float $startTime): int
    {
        return (int) ((microtime(true) - $startTime) * 1000);
    }

    private function logRequest(
        Request $request,
        ?Response $response,
        int $durationMs,
        ?\Throwable $exception = null,
    ): void {
        try {
            $apiClient = $request->attributes->get('api_client') ?? $request->attributes->get('authenticated_api_client');
            $apiKey = $request->attributes->get('api_key') ?? $request->attributes->get('authenticated_api_key');
            $client = $request->attributes->get('authenticated_client');

            $origin = $this->header($request, 'Origin');
            $referer = $this->header($request, 'Referer');
            $xSiteDomain = $this->header($request, 'X-Site-Domain');

            $ip = $request->ip();

            if (! is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
                $ip = null;
            }

            $statusCode = $response?->getStatusCode()
                ?? ($exception !== null ? 500 : 200);
            $isError = $statusCode >= 400;
            $responseContent = $response?->getContent();
            $responseSize = is_string($responseContent) ? strlen($responseContent) : 0;

            $errorMessage = $exception !== null
                ? 'Unhandled '.$exception::class
                : ($isError ? "HTTP {$statusCode}" : null);

            ApiRequestLog::create([
                'api_client_id' => $apiClient?->id,
                'api_key_id' => $apiKey?->id,
                'client_id' => $client?->id,
                'method' => Str::substr($request->method(), 0, 10),
                'path' => $this->limit($request->path()),
                'service' => $apiClient?->type ?? 'public',
                'endpoint' => $this->limit($request->path()),
                'status_code' => $statusCode,
                'ip' => $this->limit($ip, 45),
                'hostname' => null,
                'domain' => $this->extractDomain($origin ?? $referer) ?? $this->limit($xSiteDomain),
                'site_name' => $this->limit($this->header($request, 'X-Site-Name')),
                'page_path' => $this->limit($this->header($request, 'X-Site-Page')),
                'full_url' => $this->limit($this->header($request, 'X-Site-Full-Url')),
                'client_request_time' => $this->clientRequestTime($this->header($request, 'X-Request-Time')),
                'client_user_agent' => $this->limit($this->header($request, 'X-User-Agent')),
                'user_agent' => $this->limit($this->header($request, 'User-Agent')),
                'origin' => $this->limit($origin),
                'referer' => $this->limit($referer),
                'duration_ms' => $durationMs,
                'request_size' => strlen($request->getContent()),
                'response_size' => $responseSize,
                'error_message' => $this->limit($errorMessage, 500),
                'cached' => false,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never let audit logging break the API response.
            \Log::error('Failed to log API request', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function header(Request $request, string $name): ?string
    {
        $value = $request->headers->get($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function limit(?string $value, int $maxLength = 255): ?string
    {
        return $value === null ? null : Str::substr($value, 0, $maxLength);
    }

    private function clientRequestTime(?string $value): ?Carbon
    {
        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        $timestamp = (int) $value;

        // Keep timestamps within 2000-2100 so malformed client headers cannot fail the insert.
        if ($timestamp < 946684800 || $timestamp > 4102444800) {
            return null;
        }

        try {
            return Carbon::createFromTimestamp($timestamp);
        } catch (\Throwable) {
            return null;
        }
    }

    private function extractDomain(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? $this->limit($host) : null;
    }
}
