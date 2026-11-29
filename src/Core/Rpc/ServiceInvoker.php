<?php
namespace HexaGen\Core\Rpc;

use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Finds the service for "/package.Service/Method" and calls the method.
 *
 * A method can work with typed protobuf messages (google/protobuf):
 *
 *     public function Search(SearchRequest $request): SearchReply
 *
 * Then the message is decoded from, and encoded to, whatever codec the client
 * uses (binary protobuf or JSON). A method typed with string receives the raw
 * payload and returns raw bytes in the same codec:
 *
 *     public function Search(string $message): string
 *
 * Any extra parameter typed Symfony\Component\HttpFoundation\Request receives
 * the HTTP request (headers, metadata, the authenticated user...).
 */
final class ServiceInvoker
{
    private const MESSAGE = 'Google\\Protobuf\\Internal\\Message';

    public function __construct(private readonly ?ContainerInterface $container = null)
    {
    }

    /** @return array{0: object, 1: string} */
    public function resolve(string $path): array
    {
        $parts = explode('/', trim($path, '/'));
        // /package.Service/Method: identifiers only, never magic methods.
        if (count($parts) !== 2
            || !preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $parts[0])
            || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $parts[1])) {
            throw new RpcException(Code::InvalidArgument, 'Invalid RPC path');
        }
        [$service, $method] = $parts;

        // Global service first, then the slice named by the first segment.
        $class = 'HexaGen\\Grpc\\' . $service;
        if (!$this->exists($class)) {
            $slice = self::sliceName(explode('.', $service)[0]);
            $class = "HexaGen\\Slices\\{$slice}\\Controller\\{$slice}GrpcController";
        }
        if (!$this->exists($class)) {
            throw new RpcException(Code::Unimplemented, "Unknown service {$service}");
        }

        $instance = $this->container?->has($class) ? $this->container->get($class) : new $class();

        $reflection = new \ReflectionClass($instance);
        if (!$reflection->hasMethod($method)
            || !$reflection->getMethod($method)->isPublic()
            || $reflection->getMethod($method)->isStatic()) {
            throw new RpcException(Code::Unimplemented, "Unknown method {$service}/{$method}");
        }

        return [$instance, $method];
    }

    /** Decodes $payload, calls the method and encodes its result with the same codec. */
    public function invoke(object $instance, string $method, string $payload, string $codec, Request $request): string
    {
        $reflection = new \ReflectionMethod($instance, $method);
        $params     = $reflection->getParameters();

        $messageClass = null;
        $args = [];
        foreach ($params as $i => $param) {
            $type = $param->getType();
            $name = $type instanceof \ReflectionNamedType ? $type->getName() : null;

            if ($name === Request::class) {
                $args[] = $request;
            } elseif ($i === 0 && $name !== null && is_subclass_of($name, self::MESSAGE)) {
                $messageClass = $name;
                $args[] = self::decode($name, $payload, $codec);
            } elseif ($i === 0) {
                $args[] = $payload;
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                throw new \LogicException("Cannot resolve parameter \${$param->getName()} of {$reflection->class}::{$method}()");
            }
        }

        $result = $instance->$method(...$args);

        if (is_a($result, self::MESSAGE)) {
            return $codec === 'json' ? $result->serializeToJsonString() : $result->serializeToString();
        }
        if (is_string($result)) {
            return $result;
        }

        $expected = $messageClass ? 'a protobuf message' : 'a string';
        throw new \LogicException("{$reflection->class}::{$method}() must return {$expected}, " . get_debug_type($result) . ' returned');
    }

    private static function decode(string $class, string $payload, string $codec): object
    {
        $message = new $class();
        try {
            if ($codec === 'json') {
                // Unknown fields are ignored, so newer clients keep working.
                $message->mergeFromJsonString($payload === '' ? '{}' : $payload, true);
            } else {
                $message->mergeFromString($payload);
            }
        } catch (\Throwable) {
            throw new RpcException(Code::InvalidArgument, 'Invalid request message');
        }

        return $message;
    }

    /**
     * The slice folder for a proto package, ignoring case: protobuf packages are
     * lowercase by convention ("orderitems"), slice folders are not ("OrderItems").
     */
    private static function sliceName(string $package): string
    {
        static $cache = [];
        $slices = \HexaGen\Core\Application::basePath('src/Slices');
        $key    = $slices . '|' . strtolower($package);
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        foreach (glob($slices . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (strtolower(basename($dir)) === strtolower($package)) {
                return $cache[$key] = basename($dir);
            }
        }

        return ucfirst($package); // not cached: the slice may be created later
    }

    private function exists(string $class): bool
    {
        return ($this->container?->has($class) ?? false) || class_exists($class);
    }
}
