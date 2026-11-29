<?php
/**
 * Logging Configuration
 *
 * Defines log channels. The 'default' channel is used when you call log()->info(...).
 * You can stack several channels with the 'stack' driver.
 *
 * Drivers disponibles: 'file', 'stderr', 'stack'
 */
return [

    'default' => getenv('LOG_CHANNEL') ?: 'stack',

    'channels' => [

        'stack' => [
            'driver'   => 'stack',
            'channels' => ['file', 'stderr'],
        ],

        'file' => [
            'driver' => 'file',
            'path'   => dirname(__DIR__) . '/var/log/app.log',
            'level'  => getenv('LOG_LEVEL') ?: 'debug',
        ],

        'stderr' => [
            'driver' => 'stderr',
            'level'  => getenv('LOG_LEVEL') ?: 'debug',
        ],

    ],

];
