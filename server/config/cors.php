<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    /*
    | Custom encryption/HMAC headers must be exposed or browsers cannot read
    | them on cross-origin responses (e.g. Next.js on :3000 → API on :8000).
    */
    'exposed_headers' => [
        'X-Payload-Encrypted',
        'X-Encryption-Version',
        'X-Request-Id',
        'X-Correlation-Id',
    ],

    'max_age' => 0,

    'supports_credentials' => false,

];
