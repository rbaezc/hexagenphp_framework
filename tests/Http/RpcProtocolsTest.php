<?php
namespace HexaGen\Grpc {
    use Google\Protobuf\StringValue;
    use HexaGen\Core\Rpc\Code;
    use HexaGen\Core\Rpc\RpcException;
    use Symfony\Component\HttpFoundation\Request;

    /** Typed test service: messages are decoded and encoded by the framework. */
    final class TestGreeter
    {
        public function Greet(StringValue $name, Request $http): StringValue
        {
            $greeting = $http->headers->get('X-Greeting', 'Hello');
            return new StringValue(['value' => "{$greeting}, {$name->getValue()}"]);
        }

        public function Find(StringValue $id): StringValue
        {
            throw new RpcException(Code::NotFound, 'No such flight');
        }
    }
}

namespace Tests\Http {

    use Google\Protobuf\StringValue;
    use HexaGen\Core\Config;
    use HexaGen\Core\Kernel;
    use HexaGen\Core\Rpc\Code;
    use HexaGen\Core\Rpc\Protocol;
    use PHPUnit\Framework\TestCase;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;

    /** Rejects every request, like an auth middleware without credentials. */
    final class RejectAllMiddleware
    {
        public function handle(Request $request, callable $next): Response
        {
            return new Response('denied', 401);
        }
    }

    final class RpcProtocolsTest extends TestCase
    {
        protected function setUp(): void
        {
            putenv('GRPC_ENABLED=true');
        }

        protected function tearDown(): void
        {
            putenv('GRPC_ENABLED');
            Config::flush();
        }

        private static function nameMessage(string $value): string
        {
            return (new StringValue(['value' => $value]))->serializeToString();
        }

        private static function frame(string $message, int $flag = 0): string
        {
            return pack('CN', $flag, strlen($message)) . $message;
        }

        private function call(string $path, string $contentType, string $body, array $headers = []): Response
        {
            $server = ['CONTENT_TYPE' => $contentType];
            foreach ($headers as $name => $value) {
                $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
            }
            return (new Kernel())->handle(Request::create($path, 'POST', [], [], [], $server, $body));
        }

        /** Splits a gRPC-Web body into [data messages, trailers]. */
        private static function grpcWeb(string $body): array
        {
            $messages = [];
            $trailers = [];
            while ($body !== '') {
                ['flag' => $flag, 'length' => $length] = unpack('Cflag/Nlength', substr($body, 0, 5));
                $chunk = substr($body, 5, $length);
                $body  = substr($body, 5 + $length);
                if ($flag & 0x80) {
                    foreach (array_filter(explode("\r\n", $chunk)) as $line) {
                        [$key, $value] = array_map('trim', explode(':', $line, 2));
                        $trailers[$key] = rawurldecode($value);
                    }
                } else {
                    $messages[] = $chunk;
                }
            }
            return [$messages, $trailers];
        }

        private static function decodeName(string $bytes): string
        {
            $message = new StringValue();
            $message->mergeFromString($bytes);
            return $message->getValue();
        }

        // ── Detection ────────────────────────────────────────────────────────

        public function test_detects_each_protocol(): void
        {
            $detect = fn (string $type, array $headers = [], string $method = 'POST') =>
                Protocol::detect(Request::create('/A.B/C', $method, [], [], [], ['CONTENT_TYPE' => $type] + $headers));

            $this->assertSame(Protocol::Grpc, $detect('application/grpc'));
            $this->assertSame(Protocol::Grpc, $detect('application/grpc+proto'));
            $this->assertSame(Protocol::GrpcWeb, $detect('application/grpc-web+proto'));
            $this->assertSame(Protocol::GrpcWebText, $detect('application/grpc-web-text'));
            $this->assertSame(Protocol::Connect, $detect('application/json', ['HTTP_CONNECT_PROTOCOL_VERSION' => '1']));
            $this->assertSame(Protocol::Connect, $detect('application/proto; charset=utf-8', ['HTTP_CONNECT_PROTOCOL_VERSION' => '1']));

            $this->assertNull($detect('application/json'), 'plain JSON APIs are not hijacked');
            $this->assertNull($detect('application/grpc', [], 'GET'));
        }

        // ── gRPC-Web ─────────────────────────────────────────────────────────

        public function test_grpc_web_puts_the_status_in_a_trailer_frame(): void
        {
            $response = $this->call('/TestGreeter/Greet', 'application/grpc-web+proto', self::frame(self::nameMessage('World')), ['X-Grpc-Web' => '1']);

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('application/grpc-web+proto', $response->headers->get('Content-Type'));
            [$messages, $trailers] = self::grpcWeb($response->getContent());
            $this->assertSame('Hello, World', self::decodeName($messages[0]));
            $this->assertSame('0', $trailers['grpc-status']);
        }

        public function test_grpc_web_text_is_base64(): void
        {
            $response = $this->call('/TestGreeter/Greet', 'application/grpc-web-text', base64_encode(self::frame(self::nameMessage('World'))));

            $this->assertSame('application/grpc-web-text', $response->headers->get('Content-Type'));
            [$messages, $trailers] = self::grpcWeb(base64_decode($response->getContent(), true));
            $this->assertSame('Hello, World', self::decodeName($messages[0]));
            $this->assertSame('0', $trailers['grpc-status']);
        }

        public function test_grpc_web_errors_only_send_trailers(): void
        {
            $response = $this->call('/TestGreeter/Find', 'application/grpc-web+proto', self::frame(self::nameMessage('X1')));

            [$messages, $trailers] = self::grpcWeb($response->getContent());
            $this->assertSame([], $messages);
            $this->assertSame((string) Code::NotFound->value, $trailers['grpc-status']);
            $this->assertSame('No such flight', $trailers['grpc-message']);
        }

        public function test_grpc_web_json_codec(): void
        {
            $response = $this->call('/TestGreeter/Greet', 'application/grpc-web+json', self::frame('"World"'));

            [$messages] = self::grpcWeb($response->getContent());
            $this->assertSame('"Hello, World"', $messages[0]);
        }

        // ── Connect ──────────────────────────────────────────────────────────

        public function test_connect_json(): void
        {
            $response = $this->call('/TestGreeter/Greet', 'application/json', '"World"', ['Connect-Protocol-Version' => '1', 'X-Greeting' => 'Hi']);

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('application/json', $response->headers->get('Content-Type'));
            $this->assertSame('"Hi, World"', $response->getContent());
        }

        public function test_connect_proto_with_gzip(): void
        {
            $response = $this->call('/TestGreeter/Greet', 'application/proto', gzencode(self::nameMessage('World')), [
                'Connect-Protocol-Version' => '1',
                'Content-Encoding'         => 'gzip',
            ]);

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('Hello, World', self::decodeName($response->getContent()));
        }

        public function test_connect_errors_use_http_status_and_json(): void
        {
            $headers = ['Connect-Protocol-Version' => '1'];

            $notFound = $this->call('/TestGreeter/Find', 'application/json', '"X1"', $headers);
            $this->assertSame(404, $notFound->getStatusCode());
            $this->assertSame(['code' => 'not_found', 'message' => 'No such flight'], json_decode($notFound->getContent(), true));

            $unknown = $this->call('/TestGreeter/Nope', 'application/json', '"X1"', $headers);
            $this->assertSame(501, $unknown->getStatusCode());
            $this->assertSame('unimplemented', json_decode($unknown->getContent(), true)['code']);

            $invalid = $this->call('/TestGreeter/Greet', 'application/json', '{not json', $headers);
            $this->assertSame(400, $invalid->getStatusCode());
            $this->assertSame('invalid_argument', json_decode($invalid->getContent(), true)['code']);

            $version = $this->call('/TestGreeter/Greet', 'application/json', '"X"', ['Connect-Protocol-Version' => '2']);
            $this->assertSame(400, $version->getStatusCode());
        }

        public function test_connect_middleware_rejection_becomes_a_connect_error(): void
        {
            $kernel = new Kernel();
            $kernel->addMiddleware(RejectAllMiddleware::class);
            $response = $kernel->handle(Request::create('/TestGreeter/Greet', 'POST', [], [], [], [
                'CONTENT_TYPE'                  => 'application/json',
                'HTTP_CONNECT_PROTOCOL_VERSION' => '1',
            ], '"World"'));

            $this->assertSame(401, $response->getStatusCode());
            $this->assertSame('unauthenticated', json_decode($response->getContent(), true)['code']);
        }

        // ── Limits and compression ───────────────────────────────────────────

        public function test_rejects_messages_over_the_limit(): void
        {
            Config::set('grpc.max_message_bytes', 16);

            $response = $this->call('/TestGreeter/Greet', 'application/json', json_encode(str_repeat('a', 64)), ['Connect-Protocol-Version' => '1']);

            $this->assertSame(429, $response->getStatusCode());
            $this->assertSame('resource_exhausted', json_decode($response->getContent(), true)['code']);
        }

        public function test_grpc_accepts_gzip_compressed_messages(): void
        {
            $response = $this->call('/TestGreeter/Greet', 'application/grpc', self::frame(gzencode(self::nameMessage('World')), 1), ['grpc-encoding' => 'gzip']);

            $this->assertSame('0', $response->headers->get('grpc-status'));
            $this->assertSame('Hello, World', self::decodeName(substr($response->getContent(), 5)));
        }

        public function test_grpc_rejects_unknown_compression(): void
        {
            $response = $this->call('/TestGreeter/Greet', 'application/grpc', self::frame('xx', 1), ['grpc-encoding' => 'snappy']);

            $this->assertSame((string) Code::Unimplemented->value, $response->headers->get('grpc-status'));
        }

        // ── Browsers: CORS and CSRF ──────────────────────────────────────────

        public function test_cors_allows_and_exposes_the_rpc_headers(): void
        {
            Config::set('cors.allowed_origins', ['https://app.example']);

            $preflight = (new Kernel())->handle(Request::create('/TestGreeter/Greet', 'OPTIONS', [], [], [], [
                'HTTP_ORIGIN'                         => 'https://app.example',
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD'  => 'POST',
                'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'connect-protocol-version, content-type',
            ]));
            $this->assertSame(204, $preflight->getStatusCode());
            $this->assertStringContainsString('Connect-Protocol-Version', $preflight->headers->get('Access-Control-Allow-Headers'));
            $this->assertStringContainsString('X-Grpc-Web', $preflight->headers->get('Access-Control-Allow-Headers'));

            $call = $this->call('/TestGreeter/Greet', 'application/grpc-web+proto', self::frame(self::nameMessage('World')), ['Origin' => 'https://app.example']);
            $this->assertSame('https://app.example', $call->headers->get('Access-Control-Allow-Origin'));
            $this->assertStringContainsString('Grpc-Status', $call->headers->get('Access-Control-Expose-Headers'));
        }

        public function test_cors_exposed_headers_config_is_applied(): void
        {
            putenv('GRPC_ENABLED');
            Config::set('cors.allowed_origins', ['*']);
            Config::set('cors.exposed_headers', ['X-Total-Count']);

            $response = (new \HexaGen\Core\Middleware\CorsMiddleware())->handle(
                Request::create('/items', 'GET', [], [], [], ['HTTP_ORIGIN' => 'https://app.example']),
                fn () => new Response('[]'),
            );

            $this->assertSame('X-Total-Count', $response->headers->get('Access-Control-Expose-Headers'));
        }

        public function test_csrf_does_not_block_rpc_calls(): void
        {
            Config::set('csrf.enabled', true);
            $kernel = new Kernel();
            $kernel->addMiddleware(\HexaGen\Core\Middleware\CsrfMiddleware::class);

            $response = $kernel->handle(Request::create('/TestGreeter/Greet', 'POST', [], [], [], [
                'CONTENT_TYPE'                  => 'application/json',
                'HTTP_CONNECT_PROTOCOL_VERSION' => '1',
            ], '"World"'));

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('"Hello, World"', $response->getContent());
        }
    }
}
