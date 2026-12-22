<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'up'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_filter(explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:8100,http://127.0.0.1:8100,http://localhost:5173,http://127.0.0.1:5173,http://192.168.1.7:8100,http://localhost,https://localhost,capacitor://localhost,http://10.0.2.2:8100'))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
