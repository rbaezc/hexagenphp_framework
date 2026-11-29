<?php
namespace HexaGen\Core\Rpc;

use HexaGen\Core\Config;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers unary RPC calls over gRPC, gRPC-Web and Connect, in pure PHP.
 * The Kernel sends every request that Protocol::detect() recognizes here.
 */
final class RpcServer
{
    public const DEFAULT_MAX_MESSAGE_BYTES = 4 * 1024 * 1024; // gRPC's default

    /** Response headers browsers must be able to read (CORS). */
    public const EXPOSED_HEADERS = ['Grpc-Status', 'Grpc-Message', 'Grpc-Status-Details-Bin'];

    /** Request headers gRPC-Web and Connect clients send (CORS preflight). */
    public const REQUEST_HEADERS = [
        'Content-Type', 'X-Grpc-Web', 'X-User-Agent', 'Grpc-Timeout', 'Grpc-Encoding', 'Grpc-Accept-Encoding',
        'Connect-Protocol-Version', 'Connect-Timeout-Ms', 'Connect-Accept-Encoding', 'Content-Encoding',
    ];

    /** RPC is off by default: GRPC_ENABLED=true turns on gRPC, gRPC-Web and Connect. */
    public static function enabled(): bool
    {
        return filter_var(getenv('GRPC_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param \Closure(\Throwable): void $report Reports unexpected exceptions.
     */
    public function __construct(
        private readonly ServiceInvoker $invoker,
        private readonly \Closure $report,
    ) {
    }

    /**
     * @param callable(Request, callable(Request): Response): Response $pipeline
     *        Runs the global middlewares around the RPC call.
     */
    public function handle(Request $request, Protocol $protocol, callable $pipeline): Response
    {
        $dispatched = null;

        try {
            $response = $pipeline($request, function (Request $request) use ($protocol, &$dispatched): Response {
                return $dispatched = $this->dispatch($request, $protocol);
            });
        } catch (RpcException $e) {
            return $this->error($request, $protocol, $e->rpcCode, $e->getMessage());
        } catch (\Throwable $e) {
            ($this->report)($e);
            return $this->error($request, $protocol, Code::Internal, 'Internal error');
        }

        // A middleware answered before the service ran (401, 419, 429...):
        // translate it so RPC clients get a status code they understand.
        if ($response !== $dispatched && $response->getStatusCode() >= 400) {
            $error = $this->error(
                $request,
                $protocol,
                Code::fromHttpStatus($response->getStatusCode()),
                Response::$statusTexts[$response->getStatusCode()] ?? 'Request rejected',
            );
            foreach ($response->headers->all() as $name => $values) {
                if (!in_array($name, ['content-type', 'content-length'], true)) {
                    $error->headers->set($name, $values);
                }
            }
            return $error;
        }

        return $response;
    }

    private function dispatch(Request $request, Protocol $protocol): Response
    {
        try {
            $codec = $protocol->codec($request);
            if ($codec === null) {
                throw new RpcException(Code::Unimplemented, 'Unsupported codec');
            }

            $max  = (int) Config::get('grpc.max_message_bytes', self::DEFAULT_MAX_MESSAGE_BYTES);
            $body = $request->getContent();
            if (strlen($body) > $max * 2 + 16) { // base64 and framing overhead
                throw new RpcException(Code::ResourceExhausted, 'Message too large');
            }

            $payload = $this->readMessage($request, $protocol, $body);
            if (strlen($payload) > $max) {
                throw new RpcException(Code::ResourceExhausted, 'Message too large');
            }

            [$instance, $method] = $this->invoker->resolve($request->getPathInfo());
            $reply = $this->invoker->invoke($instance, $method, $payload, $codec, $request);
        } catch (RpcException $e) {
            return $this->error($request, $protocol, $e->rpcCode, $e->getMessage());
        } catch (\Throwable $e) {
            ($this->report)($e);
            return $this->error($request, $protocol, Code::Internal, 'Internal error');
        }

        return $this->success($request, $protocol, $reply);
    }

    // ── Request decoding ─────────────────────────────────────────────────────

    private function readMessage(Request $request, Protocol $protocol, string $body): string
    {
        if ($protocol === Protocol::Connect) {
            if ($request->headers->get('Connect-Protocol-Version') !== '1') {
                throw new RpcException(Code::InvalidArgument, 'Unsupported Connect-Protocol-Version');
            }
            return match (strtolower((string) $request->headers->get('Content-Encoding', 'identity'))) {
                'identity', '' => $body,
                'gzip'         => self::gunzip($body),
                default        => throw new RpcException(Code::Unimplemented, 'Unsupported Content-Encoding'),
            };
        }

        if ($protocol === Protocol::GrpcWebText) {
            $decoded = base64_decode($body, true);
            if ($decoded === false) {
                throw new RpcException(Code::InvalidArgument, 'Invalid base64 body');
            }
            $body = $decoded;
        }

        // Length-prefixed message: 1 flag byte + 4 bytes big-endian length + message.
        if (strlen($body) < 5) {
            throw new RpcException(Code::InvalidArgument, 'Missing gRPC message frame');
        }
        $header = unpack('Cflag/Nlength', substr($body, 0, 5));
        $message = substr($body, 5, $header['length']);
        if (strlen($message) !== $header['length'] || strlen($body) !== 5 + $header['length']) {
            throw new RpcException(Code::InvalidArgument, 'gRPC frame length mismatch');
        }
        if ($header['flag'] & 0x01) {
            $encoding = strtolower((string) $request->headers->get('grpc-encoding', ''));
            if ($encoding !== 'gzip') {
                throw new RpcException(Code::Unimplemented, 'Unsupported message compression');
            }
            $message = self::gunzip($message);
        }

        return $message;
    }

    private static function gunzip(string $data): string
    {
        $max = (int) Config::get('grpc.max_message_bytes', self::DEFAULT_MAX_MESSAGE_BYTES);
        $out = @gzdecode($data, $max + 1);
        if ($out === false) {
            throw new RpcException(Code::InvalidArgument, 'Invalid gzip data');
        }
        if (strlen($out) > $max) {
            throw new RpcException(Code::ResourceExhausted, 'Message too large');
        }
        return $out;
    }

    // ── Responses ────────────────────────────────────────────────────────────

    private function success(Request $request, Protocol $protocol, string $reply): Response
    {
        return match ($protocol) {
            Protocol::Connect => new Response($reply, 200, [
                'Content-Type' => $request->headers->get('Content-Type'),
            ]),
            Protocol::Grpc => new Response(self::frame(0x00, $reply), 200, [
                'Content-Type' => self::grpcContentType($request, 'application/grpc'),
                'grpc-status'  => '0',
                'grpc-message' => 'OK',
            ]),
            Protocol::GrpcWeb, Protocol::GrpcWebText => $this->grpcWeb(
                $request,
                $protocol,
                self::frame(0x00, $reply) . self::trailers(Code::Ok, ''),
            ),
        };
    }

    private function error(Request $request, Protocol $protocol, Code $code, string $message): Response
    {
        return match ($protocol) {
            Protocol::Connect => new Response(
                json_encode(['code' => $code->connectName(), 'message' => $message], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $code->httpStatus(),
                ['Content-Type' => 'application/json'],
            ),
            // "Trailers-only": the status travels in the headers of an empty response.
            Protocol::Grpc => new Response('', 200, [
                'Content-Type' => self::grpcContentType($request, 'application/grpc'),
                'grpc-status'  => (string) $code->value,
                'grpc-message' => rawurlencode($message),
            ]),
            Protocol::GrpcWeb, Protocol::GrpcWebText => $this->grpcWeb($request, $protocol, self::trailers($code, $message)),
        };
    }

    private function grpcWeb(Request $request, Protocol $protocol, string $body): Response
    {
        $text = $protocol === Protocol::GrpcWebText;

        return new Response($text ? base64_encode($body) : $body, 200, [
            'Content-Type' => self::grpcContentType($request, $text ? 'application/grpc-web-text' : 'application/grpc-web'),
        ]);
    }

    private static function frame(int $flag, string $data): string
    {
        return pack('CN', $flag, strlen($data)) . $data;
    }

    /** gRPC-Web trailer frame (flag 0x80): HTTP/1-style header lines in the body. */
    private static function trailers(Code $code, string $message): string
    {
        $lines = "grpc-status: {$code->value}\r\n";
        if ($message !== '') {
            $lines .= 'grpc-message: ' . rawurlencode($message) . "\r\n";
        }
        return self::frame(0x80, $lines);
    }

    /** Echo the client's content type when it is one of ours, so +proto/+json is kept. */
    private static function grpcContentType(Request $request, string $fallback): string
    {
        $type = strtolower(trim(explode(';', (string) $request->headers->get('Content-Type', ''))[0]));
        return str_starts_with($type, $fallback) ? $type : $fallback;
    }
}
