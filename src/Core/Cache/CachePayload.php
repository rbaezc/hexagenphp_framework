<?php
namespace HexaGen\Core\Cache;

use HexaGen\Core\Security\AppKey;

/**
 * Serializa valores de caché con firma HMAC (APP_KEY).
 *
 * Formato: "hgc1:<base64(serialize(valor))>:<hmac>"
 *
 * unserialize() sobre datos que otro proceso pudo escribir (archivos en
 * var/cache, un Redis compartido) permite inyectar objetos PHP. Solo se
 * deserializan valores firmados por esta aplicación; cualquier otra cosa
 * (formato anterior, datos alterados) se trata como un fallo de caché.
 */
final class CachePayload
{
    private const PREFIX  = 'hgc1';
    private const PURPOSE = 'cache';

    public static function encode(mixed $value): string
    {
        $body = base64_encode(serialize($value));
        return self::PREFIX . ':' . $body . ':' . AppKey::sign(self::PURPOSE, $body);
    }

    /**
     * @return array{0: bool, 1: mixed} [encontrado, valor]
     */
    public static function decode(string $payload): array
    {
        $parts = explode(':', $payload);
        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            return [false, null];
        }

        [, $body, $signature] = $parts;
        if (!hash_equals(AppKey::sign(self::PURPOSE, $body), $signature)) {
            return [false, null];
        }

        $raw = base64_decode($body, true);
        if ($raw === false) {
            return [false, null];
        }

        // serialize(false) es el único payload legítimo que deserializa a false.
        $value = unserialize($raw);
        if ($value === false && $raw !== serialize(false)) {
            return [false, null];
        }

        return [true, $value];
    }
}
