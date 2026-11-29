<?php
/**
 * Authentication Configuration
 *
 * Defines guards and providers. The default guard is used when
 * you call auth()->user() or use the AuthMiddleware.
 *
 * Guards disponibles: 'session', 'jwt'
 */
return [

    'default' => getenv('AUTH_GUARD') ?: 'session',

    'guards' => [

        'session' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        'jwt' => [
            'driver'   => 'jwt',
            'provider' => 'users',
            'secret'   => getenv('JWT_SECRET') ?: '',
            'ttl'      => (int)(getenv('JWT_TTL') ?: 3600), // segundos
        ],

    ],

    'providers' => [

        'users' => [
            // Model class that implements Authenticatable
            // 'model' => \HexaGen\Slices\Users\Domain\User::class,
            'model' => null,
        ],

    ],

];
