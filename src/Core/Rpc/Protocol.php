<?php
namespace HexaGen\Core\Rpc;

use Symfony\Component\HttpFoundation\Request;

/**
 * The RPC wire protocols HexaGen PHP answers. All of them are unary only.
 *
 * - Grpc:        application/grpc[+proto|+json]. Status codes go in the response
 *                headers ("trailers-only"), because PHP cannot write HTTP/2 trailers.
 * - GrpcWeb:     application/grpc-web[+proto|+json]. Status codes go in a trailer
 *                frame inside the body, so no HTTP trailers are needed.
 * - GrpcWebText: application/grpc-web-text[+proto]. Same as GrpcWeb, base64-encoded.
 * - Connect:     application/proto or application/json with Connect-Protocol-Version: 1.
 */
enum Protocol: string
{
    case Grpc        = 'grpc';
    case GrpcWeb     = 'grpc-web';
    case GrpcWebText = 'grpc-web-text';
    case Connect     = 'connect';

    public static function detect(Request $request): ?self
    {
        if ($request->getMethod() !== 'POST') {
            return null;
        }

        $type = self::mediaType($request);

        return match (true) {
            $type === 'application/grpc-web-text', str_starts_with($type, 'application/grpc-web-text+') => self::GrpcWebText,
            $type === 'application/grpc-web', str_starts_with($type, 'application/grpc-web+')           => self::GrpcWeb,
            $type === 'application/grpc', str_starts_with($type, 'application/grpc+')                   => self::Grpc,
            ($type === 'application/proto' || $type === 'application/json')
                && $request->headers->has('Connect-Protocol-Version')                                   => self::Connect,
            default => null,
        };
    }

    /**
     * A browser's CORS preflight for an RPC call: OPTIONS on "/package.Service/Method".
     * RPC paths are not router routes, so the Kernel answers these itself.
     */
    public static function isPreflight(Request $request): bool
    {
        return $request->getMethod() === 'OPTIONS'
            && $request->headers->has('Access-Control-Request-Method')
            && preg_match('#^/[A-Za-z_][A-Za-z0-9_.]*/[A-Za-z][A-Za-z0-9_]*$#', $request->getPathInfo()) === 1;
    }

    /**
     * Message codec: "proto" or "json". Null when the content type names a codec
     * HexaGen PHP does not support (for example application/grpc+thrift).
     */
    public function codec(Request $request): ?string
    {
        $type = self::mediaType($request);

        if ($this === self::Connect) {
            return $type === 'application/json' ? 'json' : 'proto';
        }

        $suffix = str_contains($type, '+') ? substr($type, strrpos($type, '+') + 1) : 'proto';

        return match ($suffix) {
            'proto' => 'proto',
            'json'  => $this === self::GrpcWebText ? null : 'json',
            default => null,
        };
    }

    private static function mediaType(Request $request): string
    {
        return strtolower(trim(explode(';', (string) $request->headers->get('Content-Type', ''))[0]));
    }
}
