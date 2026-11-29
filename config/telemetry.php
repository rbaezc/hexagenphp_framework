<?php
/**
 * Telemetry / Observability Configuration
 *
 * Controls request tracing, metrics and span export.
 *
 * Exporters: 'log' (writes to the logger), 'otlp' (OpenTelemetry collector)
 * OTLP needs a running collector (e.g. Jaeger, Zipkin, Grafana Tempo).
 *
 * Off by default. With the 'log' exporter every request writes a line to the
 * log (about 260 bytes), so in production prefer 'otlp' or keep it off.
 */
return [

    'enabled'  => filter_var(getenv('TELEMETRY_ENABLED') ?: false, FILTER_VALIDATE_BOOLEAN),

    'service'  => getenv('OTEL_SERVICE_NAME') ?: 'hexagen-app',

    'exporter' => getenv('OTEL_EXPORTER') ?: 'log',

    'otlp' => [
        'endpoint' => getenv('OTEL_EXPORTER_OTLP_ENDPOINT') ?: 'http://localhost:4318/v1/traces',
    ],

    // Records duration, status code and route of every HTTP request
    'trace_requests' => true,

    // Records SQL queries with their duration (careful with sensitive data in production)
    'trace_queries'  => filter_var(getenv('TELEMETRY_TRACE_QUERIES') ?: false, FILTER_VALIDATE_BOOLEAN),

];
