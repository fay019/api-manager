<?php

return [
    'cache_ttl' => env('SEO_CACHE_TTL', 86400),
    'default_locale' => env('SEO_LOCALE', 'fr'),
    'auto_generate_routes' => [
        'home',
        'contact.show',
        'docs.index',
        'docs.api',
        'docs.database',
        'docs.deployment',
        'docs.readme',
        'login.show',
        'client.login',
        'client.register',
        'client.password.forgot',
    ],
];
