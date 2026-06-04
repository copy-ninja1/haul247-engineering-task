<?php

declare(strict_types=1);

return [

    'encryption' => [
        'enabled' => env('PAYLOAD_ENCRYPTION_ENABLED', true),
        'current_version' => (int) env('PAYLOAD_ENCRYPTION_KEY_VERSION', 1),
        'keys' => [
            1 => env('PAYLOAD_ENCRYPTION_KEY_V1'),
            2 => env('PAYLOAD_ENCRYPTION_KEY_V2'),
        ],
    ],

    'hmac' => [
        'enabled' => env('HMAC_VERIFICATION_ENABLED', false),
        'secret' => env('API_HMAC_SECRET'),
        'timestamp_tolerance_seconds' => (int) env('HMAC_TIMESTAMP_TOLERANCE', 300),
        'required_headers' => ['X-Signature', 'X-Timestamp', 'X-Nonce'],
    ],

    'nonce' => [
        'ttl_seconds' => (int) env('REQUEST_NONCE_TTL', 600),
    ],

    'rate_limits' => [
        'auth' => [
            'max_attempts' => (int) env('RATE_LIMIT_AUTH', 10),
            'decay_seconds' => (int) env('RATE_LIMIT_AUTH_DECAY', 60),
        ],
        'api' => [
            'max_attempts' => (int) env('RATE_LIMIT_API', 120),
            'decay_seconds' => (int) env('RATE_LIMIT_API_DECAY', 60),
        ],
        'fingerprint' => [
            'max_attempts' => (int) env('RATE_LIMIT_FINGERPRINT', 30),
            'decay_seconds' => (int) env('RATE_LIMIT_FINGERPRINT_DECAY', 60),
        ],
        'payments' => [
            'max_attempts' => (int) env('RATE_LIMIT_PAYMENTS', 20),
            'decay_seconds' => (int) env('RATE_LIMIT_PAYMENTS_DECAY', 60),
        ],
        'tracking' => [
            'max_attempts' => (int) env('RATE_LIMIT_TRACKING', 200),
            'decay_seconds' => (int) env('RATE_LIMIT_TRACKING_DECAY', 60),
        ],
        'adaptive' => [
            'violation_threshold' => (int) env('RATE_LIMIT_VIOLATION_THRESHOLD', 3),
            'penalty_multiplier' => (float) env('RATE_LIMIT_PENALTY_MULTIPLIER', 0.5),
            'min_attempts' => (int) env('RATE_LIMIT_MIN_ATTEMPTS', 5),
        ],
    ],

    'headers' => [
        'frame_options' => 'DENY',
        'content_type_options' => 'nosniff',
        'referrer_policy' => 'strict-origin-when-cross-origin',
        'permissions_policy' => 'geolocation=(), microphone=(), camera=()',
    ],

];
