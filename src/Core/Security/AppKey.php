<?php
namespace HexaGen\Core\Security;

/**
 * Single reader for APP_KEY.
 *
 * Accepted formats for the encryption key (32 bytes, AES-256):
 *   - "base64:<32 bytes in base64>"
 *   - 64 hex characters (what .env.example asks for)
 *   - any other string of 32+ characters: derived with SHA-256
 */
final class AppKey
{
    /** APP_KEY as is; throws when it is not set. */
    public static function raw(): string
    {
        $key = (string) getenv('APP_KEY');
        if ($key === '') {
            throw new \RuntimeException('APP_KEY is not set. Generate one with: php -r "echo bin2hex(random_bytes(32));"');
        }
        return $key;
    }

    /** 32-byte key for symmetric encryption. */
    public static function encryptionKey(): string
    {
        $key = self::raw();

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $decoded;
            }
        } elseif (strlen($key) === 64 && ctype_xdigit($key)) {
            return hex2bin($key);
        }

        return hash('sha256', $key, true);
    }

    /**
     * Key the "encrypted" cast used up to v2.1.x: base64_decode(APP_KEY)
     * without validation. Only used to decrypt old data.
     */
    public static function legacyEncryptionKey(): string
    {
        return base64_decode(self::raw());
    }

    /** HMAC-SHA256 separated by purpose, so a signature is not valid in another context. */
    public static function sign(string $purpose, string $data): string
    {
        return hash_hmac('sha256', $purpose . "\0" . $data, self::raw());
    }
}
