<?php

/*
 * -------------------------------------------
 * LocoNav Extension Configuration
 * -------------------------------------------
 *
 * Credentials are not configured here: each organisation connects its own LocoNav
 * account from Fleet-Ops (Connectivity > Telematics), and the credentials are stored,
 * encrypted, on that telematic connection.
 */
return [
    'api' => [
        'version' => '0.1.0',
        'routing' => [
            'prefix'          => 'loconav',
            'internal_prefix' => 'int',
        ],
    ],

    // The LocoNav API used when a connection does not set its own base URL.
    'base_url' => env('LOCONAV_BASE_URL', 'https://marketplace.loconav.com'),

    // The path, under the base URL, of LocoNav's v1 API.
    'namespace' => 'api/v1',

    // Page size requested when discovering devices.
    'per_page' => (int) env('LOCONAV_PER_PAGE', 100),
];
