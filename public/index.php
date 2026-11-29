<?php
// public/index.php

require_once __DIR__ . '/../vendor/autoload.php';

// 1. Create the framework kernel ONCE
$kernel = new HexaGen\Core\Kernel();

// ── Providers ────────────────────────────────────────────────────────────────
// Providers listed in composer.json (extra.hexagen.providers) load automatically.
// To add your own:
// $kernel->addProvider(\App\Providers\AuthServiceProvider::class);

// ── Middlewares globales opcionales ──────────────────────────────────────────
// CSRF: enable it for apps with HTML forms. Configure exclusions in config/csrf.php.
// $kernel->addMiddleware(\HexaGen\Core\Middleware\CsrfMiddleware::class);
//
// Pure APIs with JWT/API keys do not need CSRF.
// Add your API routes to 'except' in config/csrf.php instead of skipping the middleware.

$kernel->boot();

// 2. Define how each request is handled
$handler = static function () use ($kernel) {
    // FrankenPHP provides the current request natively
    $request = Symfony\Component\HttpFoundation\Request::createFromGlobals();
    
    $response = $kernel->handle($request);
    
    $response->send();
    
    // Quick per-request cleanup
    $kernel->terminate($request, $response);
};

if (function_exists('frankenphp_handle_request')) {
    // 3. The worker loop that keeps the framework alive in memory
    $maxRequests = 1000; // Restart every 1000 requests to avoid memory leaks
    $nbRequests = 0;
    
    // frankenphp_handle_request receives the handler and runs it for each request
    while (\frankenphp_handle_request($handler)) {
        $nbRequests++;
        
        // Free memory cycles to avoid leaks
        gc_collect_cycles();
        
        if ($nbRequests >= $maxRequests) {
            break;
        }
    }
} else {
    // Development fallback for traditional servers or CLI
    $handler();
}
