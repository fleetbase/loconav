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
    'base_url' => env('LOCONAV_BASE_URL'),
];
