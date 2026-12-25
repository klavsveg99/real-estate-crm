<?php

declare(strict_types=1);

return [
    'host' => env('APP_HOST', parse_url((string) env('APP_URL', 'http://localhost:8000'), PHP_URL_HOST) ?: 'localhost'),
    'public_url' => env('PUBLIC_SITE_URL', env('APP_URL', 'http://localhost:8000')),

    'wordpress' => [
        'site_url' => env('WP_SITE_URL', 'http://localhost:8000'),
        'feed_prefix' => env('WP_FEED_PREFIX', 'wp-json/crm/v1'),
        'api_key' => env('WP_CRM_API_KEY'),
    ],

    'feed' => [
        'per_page' => 100,
        'timeout' => 15,
        'retries' => 3,
    ],

    'audit' => [
        'retention_days' => 730,
    ],
];
