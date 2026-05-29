<?php

return [
    'critical_prediction_codes' => [2, 3, 4, 5, 9],

    'api' => [
        'enabled' => filter_var(env('HELIOS_API_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'base_url' => env('HELIOS_API_BASE_URL', 'https://heliosoneapi.jancoassessoriacontabil.com.br/v1'),
        'key' => env('HELIOS_API_KEY', ''),
        'timeout' => (int) env('HELIOS_API_TIMEOUT', 12),
        'connect_timeout' => (int) env('HELIOS_API_CONNECT_TIMEOUT', 5),
        'verify_ssl' => filter_var(env('HELIOS_API_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
    ],
];
