<?php
namespace HexaGen\Grpc {
    /** Test service: /TestEcho/Say returns the message it received. */
    final class TestEcho
    {
        public static ?string $received = null;

        public function Say(string $message): string
        {
            self::$received = $message;
            return 'echo:' . $message;
        }

        public function Boom(string $message): string
        {
            throw new \RuntimeException('internal secret');
        }

        public static function Hidden(string $message): string
        {
            return 'static methods are never called';
        }
    }
}

namespace Tests\Http {

    use HexaGen\Core\Kernel;
    use HexaGen\Grpc\TestEcho;
    use PHPUnit\Framework\TestCase;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;

    /** Rejects every request: proves RPC calls go through the global middlewares. */
    final class DenyAllMiddleware
    {
        public function handle(Request $request, callable $next): Response
        {
            return new Response('denied', 401);
        }
    }

    final class GrpcKernelTest extends TestCase
    {
        protected function setUp(): void
        {
            TestEcho::$received = null;
        }

        protected function tearDown(): void
        {
            putenv('GRPC_ENABLED');
        }

        private function grpc(string $path, string $message): Request
        {
            $frame = pack('C', 0) . pack('N', strlen($message)) . $message;
            return Request::create($path, 'POST', [], [], [], ['CONTENT_TYPE' => 'application/grpc'], $frame);
        }

        public function test_disabled_by_default(): void
        {
            $response = (new Kernel())->handle($this->grpc('/TestEcho/Say', 'hello'));

            $this->assertNull(TestEcho::$received, 'the service must not run');
            $this->assertNull($response->headers->get('grpc-status'));
        }

        public function test_strips_the_frame_and_frames_the_reply(): void
        {
            putenv('GRPC_ENABLED=true');
            $response = (new Kernel())->handle($this->grpc('/TestEcho/Say', 'hello'));

            $this->assertSame('hello', TestEcho::$received, 'the method only receives the message, without the 5-byte frame header');
            $this->assertSame('0', $response->headers->get('grpc-status'));
            $this->assertSame(pack('C', 0) . pack('N', 10) . 'echo:hello', $response->getContent());
        }

        public function test_goes_through_the_global_middlewares(): void
        {
            putenv('GRPC_ENABLED=true');
            $kernel = new Kernel();
            $kernel->addMiddleware(DenyAllMiddleware::class);

            $response = $kernel->handle($this->grpc('/TestEcho/Say', 'hello'));

            $this->assertNull(TestEcho::$received);
            // The middleware's 401 becomes a status gRPC clients understand.
            $this->assertSame('16', $response->headers->get('grpc-status'), 'UNAUTHENTICATED');
        }

        public function test_rejects_magic_methods_static_methods_and_invalid_paths(): void
        {
            putenv('GRPC_ENABLED=true');
            $kernel = new Kernel();

            $this->assertSame('3', $kernel->handle($this->grpc('/TestEcho/__construct', 'x'))->headers->get('grpc-status'));
            $this->assertSame('3', $kernel->handle($this->grpc('/Test%5CEcho/Say', 'x'))->headers->get('grpc-status'));
            $this->assertSame('12', $kernel->handle($this->grpc('/TestEcho/Hidden', 'x'))->headers->get('grpc-status'));
            $this->assertSame('12', $kernel->handle($this->grpc('/NoSuchService/Say', 'x'))->headers->get('grpc-status'));
            $this->assertSame('3', $kernel->handle(Request::create('/TestEcho/Say', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/grpc'], 'ab'))->headers->get('grpc-status'));
        }

        public function test_does_not_expose_the_exception_message(): void
        {
            putenv('GRPC_ENABLED=true');
            $response = (new Kernel())->handle($this->grpc('/TestEcho/Boom', 'x'));

            $this->assertSame('13', $response->headers->get('grpc-status'));
            $this->assertStringNotContainsString('secret', (string) $response->headers->get('grpc-message'));
        }
    }
}
