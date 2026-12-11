<?php

return [

    'monitoring' => [
        'allow_private_urls' => (bool) env('PULSEWATCH_ALLOW_PRIVATE_URLS', false),
        'default_interval_seconds' => (int) env('PULSEWATCH_DEFAULT_INTERVAL', 300),
        'default_timeout_seconds' => (int) env('PULSEWATCH_DEFAULT_TIMEOUT', 10),

        // How many consecutive failures before we call it DOWN.
        'failure_threshold' => 2,

        // Identifies our bot politely to the sites we hit.
        'user_agent' => 'PulseWatch/1.0 (+https://pulsewatch.test/bot)',
    ],
    'retention' => [
        'raw_checks_days' => (int) env('PULSEWATCH_RAW_RETENTION_DAYS', 7),
        'hourly_stats_days' => (int) env('PULSEWATCH_HOURLY_RETENTION_DAYS', 90),
    ],

    'plans' => [
        'free' => [
            'max_monitors' => 5,
            'min_interval_seconds' => 300,
        ],
    ],

];
