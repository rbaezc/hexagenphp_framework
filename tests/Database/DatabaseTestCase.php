<?php
namespace Tests\Database;

use HexaGen\Core\Database\DatabaseConnection;
use HexaGen\Core\Database\Model;
use HexaGen\Core\Database\Schema\Schema;
use PHPUnit\Framework\TestCase;

/**
 * Base para tests que corren contra varios motores.
 *
 * Por defecto usa SQLite en memoria. Las subclases *PostgresTest cambian
 * $driver a 'pgsql' y se omiten si no hay servidor configurado:
 *
 *   HEXAGEN_TEST_PGSQL="host=127.0.0.1;port=5432;dbname=hexagen_test"
 *   HEXAGEN_TEST_PGSQL_USER=postgres HEXAGEN_TEST_PGSQL_PASSWORD=secreto
 */
abstract class DatabaseTestCase extends TestCase
{
    protected static string $driver = 'sqlite';

    protected \PDO $pdo;
    protected Schema $schema;

    /** Tablas que el test crea; se eliminan antes y después de cada test (en este orden). */
    protected array $tables = [];

    protected function setUp(): void
    {
        $this->pdo    = static::makePdo();
        $this->schema = new Schema($this->pdo);

        $pdo = $this->pdo;
        Model::setConnection(new class($pdo) extends DatabaseConnection {
            public function __construct(private \PDO $injected) {}
            public function getPdo(): \PDO { return $this->injected; }
        });

        $this->dropTables();
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo)) {
            $this->dropTables();
        }
    }

    protected static function makePdo(): \PDO
    {
        $options = [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        ];

        if (static::$driver === 'pgsql') {
            $dsn = getenv('HEXAGEN_TEST_PGSQL');
            if (!$dsn) {
                static::markTestSkipped('Define HEXAGEN_TEST_PGSQL para probar contra PostgreSQL.');
            }
            return new \PDO(
                'pgsql:' . $dsn,
                getenv('HEXAGEN_TEST_PGSQL_USER') ?: null,
                getenv('HEXAGEN_TEST_PGSQL_PASSWORD') ?: null,
                $options
            );
        }

        return new \PDO('sqlite::memory:', null, null, $options);
    }

    private function dropTables(): void
    {
        foreach ($this->tables as $table) {
            $this->schema->dropIfExists($table);
        }
    }
}
