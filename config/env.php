<?php
/**
 * Environment Variables Configuration
 *
 * Defines which environment variables are required for the app to boot.
 * The framework validates them in boot() and fails fast with a clear message
 * when one is missing, instead of failing with cryptic errors at runtime.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Variables requeridas
    |--------------------------------------------------------------------------
    | The app will NOT boot if any of these is missing.
    | Uncomment the ones that apply to your project.
    */
    'required' => [
        'APP_KEY',
        // 'DB_DSN',
        // 'JWT_SECRET',
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional variables with documented defaults
    |--------------------------------------------------------------------------
    | Documentation only — the framework does not fail if they are missing.
    */
    'optional' => [
        'APP_DEBUG'              => 'false',
        'APP_HTTPS'              => 'false',
        'APP_ENV'                => 'production',
        'LOG_CHANNEL'            => 'stack',
        'LOG_LEVEL'              => 'debug',
        'CACHE_DRIVER'           => 'file',
        'QUEUE_DRIVER'           => 'sync',
        'CORS_ALLOWED_ORIGINS'   => '',
        'RATE_LIMIT_REQUESTS'    => '60',
        'RATE_LIMIT_WINDOW'      => '60',
        'TELEMETRY_ENABLED'      => 'false',
        'OTEL_SERVICE_NAME'      => 'hexagen-app',
    ],

];
