<?php
namespace HexaGen\Core\Security;

/**
 * Lectura única de APP_KEY.
 *
 * Formatos aceptados para la clave de cifrado (32 bytes, AES-256):
 *   - "base64:<32 bytes en base64>"
 *   - 64 caracteres hexadecimales (lo que genera .env.example)
 *   - cualquier otra cadena de 32+ caracteres: se deriva con SHA-256
 */
final class AppKey
{
    /** APP_KEY tal cual; lanza si no está configurada. */
    public static function raw(): string
    {
        $key = (string) getenv('APP_KEY');
        if ($key === '') {
            throw new \RuntimeException('APP_KEY no está configurada. Genera una con: php -r "echo bin2hex(random_bytes(32));"');
        }
        return $key;
    }

    /** Clave de 32 bytes para cifrado simétrico. */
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
     * Clave que usaba el cast "encrypted" hasta v2.1.x: base64_decode(APP_KEY)
     * sin validar. Solo sirve para descifrar datos antiguos.
     */
    public static function legacyEncryptionKey(): string
    {
        return base64_decode(self::raw());
    }

    /** HMAC-SHA256 separado por propósito, para que una firma no valga en otro contexto. */
    public static function sign(string $purpose, string $data): string
    {
        return hash_hmac('sha256', $purpose . "\0" . $data, self::raw());
    }
}
