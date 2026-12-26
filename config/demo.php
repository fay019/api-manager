<?php

return [
    'enabled' => env('DEMO_DATA_ENABLED', false),
    'admin' => [
        'email' => env('DEMO_ADMIN_EMAIL', 'demo-admin@example.test'),
        'password' => env('DEMO_ADMIN_PASSWORD'),
    ],
    'client_password' => env('DEMO_CLIENT_PASSWORD'),
];
