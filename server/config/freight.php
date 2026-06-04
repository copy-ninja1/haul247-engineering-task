<?php

declare(strict_types=1);

return [
    'encryption' => [
        'active_version' => (int) env('FREIGHT_ENCRYPTION_KEY_VERSION', 1),
        'master_key' => env('FREIGHT_ENCRYPTION_MASTER_KEY'),
    ],

    'rate_limits' => [
        'auth_login' => [
            'max_attempts' => (int) env('FREIGHT_RATE_LOGIN_MAX', 10),
            'decay_minutes' => (int) env('FREIGHT_RATE_LOGIN_DECAY', 15),
        ],
        'auth_register' => [
            'max_attempts' => (int) env('FREIGHT_RATE_REGISTER_MAX', 5),
            'decay_minutes' => (int) env('FREIGHT_RATE_REGISTER_DECAY', 60),
        ],
        'api_default' => [
            'max_attempts' => (int) env('FREIGHT_RATE_API_MAX', 120),
            'decay_minutes' => (int) env('FREIGHT_RATE_API_DECAY', 1),
        ],
    ],

    'allowed_origins' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('FREIGHT_ALLOWED_ORIGINS', 'http://localhost:5173,http://localhost:3000'))
    ))),

    'refresh_token' => [
        'ttl_days' => (int) env('FREIGHT_REFRESH_TOKEN_TTL_DAYS', 30),
        'length' => (int) env('FREIGHT_REFRESH_TOKEN_LENGTH', 64),
    ],

    'login_attempts' => [
        'suspicious_threshold' => (int) env('FREIGHT_LOGIN_SUSPICIOUS_THRESHOLD', 5),
        'window_minutes' => (int) env('FREIGHT_LOGIN_WINDOW_MINUTES', 15),
    ],

    'device' => [
        'fingerprint_header' => 'X-Device-Fingerprint',
        'fingerprint_min_length' => 16,
    ],
];
