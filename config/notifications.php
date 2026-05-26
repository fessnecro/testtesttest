<?php

return [
    'queues' => [
        'high' => env('NOTIFICATIONS_QUEUE_HIGH', 'notifications-high'),
        'low'  => env('NOTIFICATIONS_QUEUE_LOW',  'notifications-low'),
    ],

    'idempotency' => [
        'ttl'             => (int) env('NOTIFICATIONS_IDEMPOTENCY_TTL', 86400),
        'header'          => env('NOTIFICATIONS_IDEMPOTENCY_HEADER', 'Idempotency-Key'),
        'cache_prefix'    => 'idem:',
    ],

    'dedup' => [
        'ttl'          => (int) env('NOTIFICATIONS_DEDUP_TTL', 86400),
        'cache_prefix' => 'sent:',
    ],

    'retries' => [
        'max_attempts' => (int) env('NOTIFICATIONS_MAX_ATTEMPTS', 5),
        'backoff'      => [5, 30, 120, 300, 900],
    ],

    'providers' => [
        'fail_rate' => (float) env('NOTIFICATIONS_PROVIDER_FAIL_RATE', 0.15),
    ],
];
