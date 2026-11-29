<?php
namespace HexaGen\Core\Cache;

use HexaGen\Core\Security\AppKey;

/**
 * Serializes cache values with an HMAC signature (APP_KEY).
 *
 * Format: "hgc1:<base64(serialize(value))>:<hmac>"
 *
 * unserialize() on data another process could write (files in
 * var/cache, a shared Redis) allows PHP object injection. Only values
 * signed by this application are unserialized; anything else
 * (the previous format, tampered data) is treated as a cache miss.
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
     * @return array{0: bool, 1: mixed} [found, value]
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

        // serialize(false) is the only legitimate payload that unserializes to false.
        $value = unserialize($raw);
        if ($value === false && $raw !== serialize(false)) {
            return [false, null];
        }

        return [true, $value];
    }
}
