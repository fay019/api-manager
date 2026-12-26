<?php

namespace App\Support;

final class EndpointMatcher
{
    /**
     * Match an endpoint path against exact values or "*" wildcard patterns.
     * An empty pattern list means the endpoint is unrestricted.
     */
    public static function matches(?array $patterns, string $endpoint): bool
    {
        if (empty($patterns)) {
            return true;
        }

        $normalizedEndpoint = '/'.ltrim($endpoint, '/');

        foreach ($patterns as $pattern) {
            if (! is_string($pattern)) {
                continue;
            }

            $normalizedPattern = '/'.ltrim(trim($pattern), '/');

            if ($normalizedPattern === '/') {
                continue;
            }

            $regex = '#^'.str_replace('\*', '.*', preg_quote($normalizedPattern, '#')).'$#D';

            if (preg_match($regex, $normalizedEndpoint) === 1) {
                return true;
            }
        }

        return false;
    }
}
