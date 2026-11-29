<?php
/**
 * CSRF Configuration
 *
 * Cross-Site Request Forgery protection for apps with HTML forms.
 * For pure APIs using JWT or API keys, disable CSRF or add your routes
 * to the 'except' list.
 *
 * To enable the middleware, add in public/index.php (before boot()):
 *   $kernel->addMiddleware(\HexaGen\Core\Middleware\CsrfMiddleware::class);
 *
 * In your Twig templates, include the token with:
 *   {{ csrf_field() }}         → full hidden field
 *   {{ csrf_token() }}         → the token value only
 *
 * In AJAX requests, send the header:
 *   X-CSRF-Token: <token>
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Activar / desactivar
    |--------------------------------------------------------------------------
    */
    'enabled' => true,

    /*
    |--------------------------------------------------------------------------
    | Field name in HTML forms
    |--------------------------------------------------------------------------
    */
    'token_name' => '_csrf_token',

    /*
    |--------------------------------------------------------------------------
    | Header name for AJAX / fetch requests
    |--------------------------------------------------------------------------
    */
    'header_name' => 'X-CSRF-Token',

    /*
    |--------------------------------------------------------------------------
    | Methods that require validation
    |--------------------------------------------------------------------------
    */
    'methods' => ['POST', 'PUT', 'PATCH', 'DELETE'],

    /*
    |--------------------------------------------------------------------------
    | Routes excluded from CSRF validation
    |--------------------------------------------------------------------------
    | Uses fnmatch patterns. Add your API endpoints that use
    | token authentication (JWT, API keys) instead of sessions/cookies.
    |
    | Ejemplos:
    |   '/api/*'
    |   '/webhooks/*'
    |   '/grpc/*'
    */
    'except' => [
        // '/api/*',
        // '/webhooks/*',
    ],

];
