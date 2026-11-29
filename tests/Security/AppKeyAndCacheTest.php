<?php
namespace Tests\Security;

use HexaGen\Core\Cache\CachePayload;
use HexaGen\Core\Cache\Drivers\FileCache;
use HexaGen\Core\Security\AppKey;
use PHPUnit\Framework\TestCase;

final class CacheGadget
{
    public static bool $woke = false;
    public function __wakeup(): void { self::$woke = true; }
}

final class AppKeyAndCacheTest extends TestCase
{
    private string $originalKey;
    private string $dir;

    protected function setUp(): void
    {
        $this->originalKey = (string) getenv('APP_KEY');
        $this->dir = sys_get_temp_dir() . '/hg-cache-test-' . bin2hex(random_bytes(4));
        CacheGadget::$woke = false;
    }

    protected function tearDown(): void
    {
        putenv('APP_KEY=' . $this->originalKey);
        foreach (glob($this->dir . '/*') ?: [] as $f) { unlink($f); }
        @rmdir($this->dir);
    }

    public function test_formatos_de_app_key_dan_32_bytes(): void
    {
        $bytes = random_bytes(32);

        putenv('APP_KEY=' . bin2hex($bytes));
        $this->assertSame($bytes, AppKey::encryptionKey(), 'hex de 64 caracteres');

        putenv('APP_KEY=base64:' . base64_encode($bytes));
        $this->assertSame($bytes, AppKey::encryptionKey(), 'base64:');

        putenv('APP_KEY=una-frase-larga-cualquiera-de-mas-de-32-caracteres');
        $this->assertSame(32, strlen(AppKey::encryptionKey()), 'texto libre: SHA-256');
    }

    public function test_sin_app_key_lanza(): void
    {
        putenv('APP_KEY=');
        $this->expectException(\RuntimeException::class);
        AppKey::raw();
    }

    public function test_firma_depende_del_proposito(): void
    {
        $this->assertNotSame(AppKey::sign('cache', 'x'), AppKey::sign('queue', 'x'));
    }

    public function test_cache_payload_ida_y_vuelta(): void
    {
        foreach ([['a' => 1], 'texto', 42, null, false, 0.5] as $value) {
            $this->assertSame([true, $value], CachePayload::decode(CachePayload::encode($value)));
        }
    }

    public function test_cache_payload_rechaza_datos_sin_firma_o_alterados(): void
    {
        $this->assertSame([false, null], CachePayload::decode(serialize(new CacheGadget())));

        [$prefix, $body, $sig] = explode(':', CachePayload::encode('hola'));
        $tampered = $prefix . ':' . base64_encode(serialize(new CacheGadget())) . ':' . $sig;
        $this->assertSame([false, null], CachePayload::decode($tampered));

        $this->assertFalse(CacheGadget::$woke, 'nunca se deserializa un objeto sin firma válida');
    }

    public function test_file_cache_descarta_entradas_inyectadas(): void
    {
        $cache = new FileCache($this->dir);
        $cache->set('k', ['v' => 1], 60);
        $this->assertSame(['v' => 1], $cache->get('k'));

        // Alguien con acceso a var/cache escribe un objeto serializado.
        file_put_contents($this->dir . '/' . sha1('k') . '.cache', serialize(['value' => new CacheGadget(), 'expires' => null]));

        $this->assertSame('miss', $cache->get('k', 'miss'));
        $this->assertFalse(CacheGadget::$woke);
        $this->assertFileDoesNotExist($this->dir . '/' . sha1('k') . '.cache');
    }

    public function test_cast_encrypted_lee_datos_cifrados_con_la_clave_antigua(): void
    {
        $model = new class {
            use \HexaGen\Core\Database\Traits\HasCasts;
            protected array $casts = [];
            public function enc(string $v): string { return $this->encryptCast($v); }
            public function dec(string $v): string { return $this->decryptCast($v); }
        };

        putenv('APP_KEY=' . bin2hex(random_bytes(32)));

        // Como cifraba v2.1.x: clave = base64_decode(APP_KEY).
        $iv = random_bytes(12); $tag = '';
        $enc = openssl_encrypt('dato viejo', 'aes-256-gcm', base64_decode((string) getenv('APP_KEY')), OPENSSL_RAW_DATA, $iv, $tag);
        $legacy = base64_encode($iv . $tag . $enc);

        $this->assertSame('dato viejo', $model->dec($legacy));
        $this->assertSame('dato nuevo', $model->dec($model->enc('dato nuevo')));

        // Lo nuevo ya no se descifra con la clave antigua.
        $raw = base64_decode($model->enc('x'));
        $this->assertFalse(openssl_decrypt(substr($raw, 28), 'aes-256-gcm', AppKey::legacyEncryptionKey(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16)));
    }
}
