<?php

$proxies = env('TRUSTED_PROXIES');
$hosts = env('TRUSTED_HOSTS');

return [
    /*
    | Explicit proxy IPs/CIDRs only (comma-separated). Leave empty when the
    | application is not behind a reverse proxy. Never use "*" in production.
    */
    'proxies' => is_string($proxies)
        ? array_values(array_filter(array_map('trim', explode(',', $proxies))))
        : [],

    /*
    | Additional trusted host names (comma-separated). APP_URL's host is always
    | included by the bootstrap configuration.
    */
    'hosts' => is_string($hosts)
        ? array_values(array_filter(array_map('trim', explode(',', $hosts))))
        : [],
];
