<?php

/**
 * ==========================================================
 * CORS Configuration
 * ==========================================================
 * Allow the frontend (vanilla HTML/JS) to call our API
 * from a different origin (e.g., Live Server on port 5500).
 */

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        env('FRONTEND_URL', 'http://localhost:5500'),
        'http://localhost:3000',
        'http://127.0.0.1:5500',
        'http://127.0.0.1:3000',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];
