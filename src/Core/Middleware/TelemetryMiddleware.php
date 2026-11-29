<?php
namespace HexaGen\Core\Middleware;

use HexaGen\Core\Config;
use HexaGen\Core\Observability\Telemetry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Creates a span automatically for every HTTP request.
 * Records: method, route, status code, duration and trace_id.
 *
 * Enable it by adding it as a global middleware in index.php:
 *   $kernel->addMiddleware(TelemetryMiddleware::class);
 *
 * Or by enabling trace_requests: true in config/telemetry.php
 * (in that case the Kernel registers it automatically).
 */
class TelemetryMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if (!Config::get('telemetry.enabled', false)) {
            return $next($request);
        }

        $span = Telemetry::startSpan('http.request', [
            'http.method' => $request->getMethod(),
            'http.path'   => $request->getPathInfo(),
            'http.host'   => $request->getHost(),
        ]);

        try {
            $response = $next($request);
            $span['attributes']['http.status_code'] = $response->getStatusCode();
            $span['status'] = $response->getStatusCode() >= 500 ? 'error' : 'ok';
            return $response;
        } catch (\Throwable $e) {
            $span['status'] = 'error';
            $span['error']  = $e->getMessage();
            throw $e;
        } finally {
            Telemetry::endSpan($span);
            // Expose trace_id in response header for distributed tracing correlation
            if (isset($response)) {
                $response->headers->set('X-Trace-Id', Telemetry::traceId());
            }
        }
    }
}
