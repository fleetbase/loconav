<?php

/**
 * -------------------------------------------
 * Fleetbase Core API Configuration
 * -------------------------------------------
 */
return [
    'api' => [
        'version' => '0.0.1',
        'routing' => [
            'prefix' => 'loconav',
            'internal_prefix' => 'int'
        ],
    ],
    'auth_token' => env('LOCONAV_AUTH_TOKEN'),
    'admin_token' => env('LOCONAV_ADMIN_TOKEN'),
    'user_id' => env('LOCONAV_USER_ID'),
    'base_url' => env('LOCONAV_BASE_URL', 'https://marketplace.loconav.com'),
    'primary_stream' => env('LOCONAV_PRIMARY_STREAM', 'Fleetbase'),
    'webhook_url' => env('LOCONAV_WEBHOOK_URL', url('loconav/int/v1/events/receiver'))
];
