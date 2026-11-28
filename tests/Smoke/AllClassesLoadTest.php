<?php
namespace Tests\Smoke;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Carga cada clase, interfaz, trait y enum de src/.
 *
 * Detecta errores de sintaxis y errores que solo aparecen al cargar la clase
 * (firmas incompatibles con la clase padre, tipos inválidos en propiedades...).
 * Varias clases del núcleo llegaron así a una release porque ningún test las cargaba.
 */
final class AllClassesLoadTest extends TestCase
{
    public static function sourceFiles(): iterable
    {
        $src = dirname(__DIR__, 2) . '/src';
        $it  = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));

        foreach ($it as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($src) + 1));
            yield $relative => [$file->getPathname(), $relative];
        }
    }

    #[DataProvider('sourceFiles')]
    public function test_el_archivo_compila(string $path, string $relative): void
    {
        try {
            token_get_all(file_get_contents($path), TOKEN_PARSE);
        } catch (\ParseError $e) {
            $this->fail("$relative:{$e->getLine()} — {$e->getMessage()}");
        }
        $this->addToAssertionCount(1);
    }

    #[DataProvider('sourceFiles')]
    public function test_la_clase_carga(string $path, string $relative): void
    {
        $code = file_get_contents($path);
        if (!preg_match('/^\s*(?:(?:abstract|final|readonly)\s+)*(class|interface|trait|enum)\s+(\w+)/m', $code, $m)) {
            $this->addToAssertionCount(1); // archivo de funciones (Helpers.php)
            return;
        }

        $fqcn = 'HexaGen\\' . str_replace(['/', '.php'], ['\\', ''], $relative);
        $this->assertTrue(
            class_exists($fqcn) || interface_exists($fqcn) || trait_exists($fqcn) || enum_exists($fqcn),
            "No se pudo cargar $fqcn (¿nombre de clase o namespace no coincide con la ruta PSR-4?)"
        );
    }
}
