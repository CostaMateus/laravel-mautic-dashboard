<?php

return [
    'enabled' => env('MAUTIC_DASHBOARD_ENABLED', false),

    // Demo is always local-only. Live also requires an explicit environment allowlist.
    'environments' => ['local'],
    'mode' => env('MAUTIC_DASHBOARD_MODE', 'demo'),

    'domain' => env('MAUTIC_DASHBOARD_DOMAIN'),
    'path' => env('MAUTIC_DASHBOARD_PATH', 'mautic-dashboard'),
    'guard' => env('MAUTIC_DASHBOARD_GUARD'),
    'middleware' => [],

    // Optional integration is available only in live mode.
    'integration' => [
        'enabled' => false,
    ],
];
