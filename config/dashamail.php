<?php

declare(strict_types=1);

return [
    'key' => env('DASHAMAIL_API_KEY'),
    'timeout' => (int) env('DASHAMAIL_TIMEOUT', 30),
    'connect_timeout' => (int) env('DASHAMAIL_CONNECT_TIMEOUT', 8),
    'read_retries' => (int) env('DASHAMAIL_READ_RETRIES', 0),
    'webhooks' => [
        'enabled' => (bool) env('DASHAMAIL_WEBHOOK_ENABLED', false),
        'path' => env('DASHAMAIL_WEBHOOK_PATH', 'webhooks/dashamail'),
        'key' => env('DASHAMAIL_WEBHOOK_KEY'),
        'previous_key' => env('DASHAMAIL_WEBHOOK_PREVIOUS_KEY'),
        'queue' => env('DASHAMAIL_WEBHOOK_QUEUE'),
        'connection' => env('DASHAMAIL_WEBHOOK_CONNECTION'),
        'store' => env('DASHAMAIL_WEBHOOK_CACHE'),
        'ttl' => (int) env('DASHAMAIL_WEBHOOK_TTL', 86400),
        'max_bytes' => (int) env('DASHAMAIL_WEBHOOK_MAX_BYTES', 262144),
        'middleware' => [],
    ],
];
