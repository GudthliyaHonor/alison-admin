<?php

return [
    /*
    |--------------------------------------------------------------------------
    | API Prefix
    |--------------------------------------------------------------------------
    |
    | Keep a unified API prefix to match the company project pattern.
    |
    */
    'api_prefix' => env('API_PREFIX', 'api'),

    /*
    |--------------------------------------------------------------------------
    | Module System
    |--------------------------------------------------------------------------
    */
    'modules_path' => base_path('apps'),
    'module_paths' => [
        base_path('apps'),
    ],
    'modules_cache' => base_path('app/base/bootstrap/cache/modules.php'),
    'default_module' => env('DEFAULT_MODULE', 'common'),

    /*
    |--------------------------------------------------------------------------
    | Host To Module Mapping
    |--------------------------------------------------------------------------
    |
    | Reserve this for future host-based module dispatching.
    |
    */
    'module_host_map' => [],
];
