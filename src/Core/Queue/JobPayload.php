<?php
namespace HexaGen\Core\Queue;

/**
 * Codifica jobs para guardarlos en la cola.
 *
 * Formato: "hg1:<base64(serialize(job))>:<hmac-sha256>"
 *
 * - base64: serialize() produce bytes NUL en propiedades private/protected;
 *   PostgreSQL los rechaza/trunca en columnas TEXT y el job quedaba corrupto.
 * - HMAC con APP_KEY: unserialize() sobre datos no confiables permite inyección
 *   de objetos. Solo se deserializan payloads firmados por esta aplicación, así
 *   que alguien con acceso de escritura a la tabla jobs o a Redis no puede
 *   inyectar objetos arbitrarios.
 */
final class JobPayload
{
    private const PREFIX = 'hg1';

    public static function encode(Job $job): string
    {
        $body = base64_encode(serialize($job));
        return self::PREFIX . ':' . $body . ':' . self::sign($body);
    }

    public static function decode(string $payload): Job
    {
        $parts = explode(':', $payload);
        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            throw new \RuntimeException('Payload de job con formato no reconocido.');
        }

        [, $body, $signature] = $parts;
        if (!hash_equals(self::sign($body), $signature)) {
            throw new \RuntimeException('Firma inválida en el payload del job.');
        }

        $raw = base64_decode($body, true);
        $job = $raw === false ? false : unserialize($raw);

        if (!$job instanceof Job) {
            throw new \RuntimeException('El payload no contiene un Job válido.');
        }

        return $job;
    }

    private static function sign(string $body): string
    {
        $key = (string) getenv('APP_KEY');
        if ($key === '') {
            throw new \RuntimeException('APP_KEY no está configurada; es necesaria para firmar los jobs de la cola.');
        }
        return hash_hmac('sha256', $body, $key);
    }
}
