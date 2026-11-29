<?php
/**
 * Rate Limiting Configuration
 *
 * Defines request limits per route or route group.
 * Use the RateLimitMiddleware with the limit name:
 *
 *   new Route('/api/login', [...], ['_middleware' => ['throttle:auth']])
 *
 * Or globally for every route:
 *   $kernel->addMiddleware(\HexaGen\Core\Middleware\RateLimitMiddleware::class);
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Default limit (applies when no specific one is given)
    |--------------------------------------------------------------------------
    | requests: maximum number of requests
    | window:   time window in seconds
    */
    'default' => [
        'requests' => (int)(getenv('RATE_LIMIT_REQUESTS') ?: 60),
        'window'   => (int)(getenv('RATE_LIMIT_WINDOW')   ?: 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Named limits (use them with throttle:<name> on the route)
    |--------------------------------------------------------------------------
    */
    'limits' => [

        'api' => [
            'requests' => 120,
            'window'   => 60,
        ],

        'auth' => [
            'requests' => 10,
            'window'   => 60,
        ],

        'strict' => [
            'requests' => 5,
            'window'   => 60,
        ],

    ],

];
