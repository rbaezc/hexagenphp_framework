<?php
namespace HexaGen\Grpc {
    /** Servicio gRPC de prueba: /TestEcho/Say devuelve el mensaje recibido. */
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
            throw new \RuntimeException('secreto interno');
        }
    }
}

namespace Tests\Http {

    use HexaGen\Core\Kernel;
    use HexaGen\Grpc\TestEcho;
    use PHPUnit\Framework\TestCase;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;

    /** Corta toda petición: prueba que gRPC pasa por los middlewares globales. */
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

        public function test_desactivado_por_defecto(): void
        {
            $response = (new Kernel())->handle($this->grpc('/TestEcho/Say', 'hola'));

            $this->assertNull(TestEcho::$received, 'el servicio no debe ejecutarse');
            $this->assertNull($response->headers->get('grpc-status'));
        }

        public function test_quita_el_marco_y_responde_enmarcado(): void
        {
            putenv('GRPC_ENABLED=true');
            $response = (new Kernel())->handle($this->grpc('/TestEcho/Say', 'hola'));

            $this->assertSame('hola', TestEcho::$received, 'el método recibe solo el mensaje, sin los 5 bytes del marco');
            $this->assertSame('0', $response->headers->get('grpc-status'));
            $this->assertSame(pack('C', 0) . pack('N', 9) . 'echo:hola', $response->getContent());
        }

        public function test_pasa_por_los_middlewares_globales(): void
        {
            putenv('GRPC_ENABLED=true');
            $kernel = new Kernel();
            $kernel->addMiddleware(DenyAllMiddleware::class);

            $response = $kernel->handle($this->grpc('/TestEcho/Say', 'hola'));

            $this->assertSame(401, $response->getStatusCode());
            $this->assertNull(TestEcho::$received);
        }

        public function test_rechaza_metodos_magicos_y_rutas_invalidas(): void
        {
            putenv('GRPC_ENABLED=true');
            $kernel = new Kernel();

            $this->assertSame('3', $kernel->handle($this->grpc('/TestEcho/__construct', 'x'))->headers->get('grpc-status'));
            $this->assertSame('3', $kernel->handle($this->grpc('/Test%5CEcho/Say', 'x'))->headers->get('grpc-status'));
            $this->assertSame('3', $kernel->handle(Request::create('/TestEcho/Say', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/grpc'], 'ab'))->headers->get('grpc-status'));
        }

        public function test_no_expone_el_mensaje_de_la_excepcion(): void
        {
            putenv('GRPC_ENABLED=true');
            $response = (new Kernel())->handle($this->grpc('/TestEcho/Boom', 'x'));

            $this->assertSame('13', $response->headers->get('grpc-status'));
            $this->assertStringNotContainsString('secreto', (string) $response->headers->get('grpc-message'));
        }
    }
}
