<?php
namespace Tests\Core;

use HexaGen\Core\Config;
use HexaGen\Core\Middleware\TelemetryMiddleware;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class TelemetryDefaultsTest extends TestCase
{
    private string|false $previous;

    protected function setUp(): void
    {
        $this->previous = getenv('TELEMETRY_ENABLED');
        putenv('TELEMETRY_ENABLED');
    }

    protected function tearDown(): void
    {
        putenv($this->previous === false ? 'TELEMETRY_ENABLED' : 'TELEMETRY_ENABLED=' . $this->previous);
        Config::flush();
    }

    public function test_telemetry_is_off_unless_enabled(): void
    {
        $config = require dirname(__DIR__, 2) . '/config/telemetry.php';
        $this->assertFalse($config['enabled']);

        putenv('TELEMETRY_ENABLED=true');
        $config = require dirname(__DIR__, 2) . '/config/telemetry.php';
        $this->assertTrue($config['enabled']);
    }

    public function test_middleware_adds_no_trace_header_without_config(): void
    {
        Config::flush();
        $response = (new TelemetryMiddleware())->handle(Request::create('/'), fn () => new Response('ok'));

        $this->assertFalse($response->headers->has('X-Trace-Id'));
    }
}
