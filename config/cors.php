<?php
/**
 * CORS Configuration
 *
 * Controls which origins, methods and headers can access your API.
 * For per-environment changes use CORS_ALLOWED_ORIGINS in your .env.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Allowed origins
    |--------------------------------------------------------------------------
    | Origins that may make cross-origin requests.
    | Use ['*'] only for fully public APIs without cookies/credentials.
    |
    | Examples:
    |   ['https://app.example.com', 'https://admin.example.com']
    |   ['*']
    |
    | The value can be overridden with the environment variable:
    |   CORS_ALLOWED_ORIGINS=https://app.example.com,https://admin.example.com
    */
    'allowed_origins' => array_filter(
        array_map('trim', explode(',', getenv('CORS_ALLOWED_ORIGINS') ?: ''))
    ),

    /*
    |--------------------------------------------------------------------------
    | Allowed HTTP methods
    |--------------------------------------------------------------------------
    */
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    /*
    |--------------------------------------------------------------------------
    | Headers allowed in the request
    |--------------------------------------------------------------------------
    */
    'allowed_headers' => [
        'Content-Type',
        'Authorization',
        'X-Requested-With',
        'X-Live-State',
        'X-CSRF-Token',
    ],

    /*
    |--------------------------------------------------------------------------
    | Headers exposed to the browser in the response
    |--------------------------------------------------------------------------
    */
    'exposed_headers' => [],

    /*
    |--------------------------------------------------------------------------
    | Credentials (cookies, Authorization headers)
    |--------------------------------------------------------------------------
    | Enable this only if your frontend sends cookies or Authorization headers
    | with credentials. With this on, allowed_origins can NOT be ['*'].
    */
    'allow_credentials' => false,

    /*
    |--------------------------------------------------------------------------
    | Preflight cache duration (seconds)
    |--------------------------------------------------------------------------
    | How long the browser may cache the OPTIONS response.
    | 0 = no cache. Recommended in production: 7200 (2 hours).
    */
    'max_age' => 0,

];
