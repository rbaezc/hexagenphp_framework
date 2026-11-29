<?php
namespace Tests\Database;

use HexaGen\Core\Database\DatabaseConnection;
use HexaGen\Core\Database\Model;
use HexaGen\Core\Database\Schema\Schema;
use PHPUnit\Framework\TestCase;

/**
 * Base para tests que corren contra varios motores.
 *
 * Por defecto usa SQLite en memoria. Las subclases *PostgresTest y *MysqlTest
 * cambian $driver a 'pgsql' o 'mysql' y se omiten si no hay servidor configurado:
 *
 *   HEXAGEN_TEST_PGSQL="host=127.0.0.1;port=5432;dbname=hexagen_test"
 *   HEXAGEN_TEST_PGSQL_USER=postgres HEXAGEN_TEST_PGSQL_PASSWORD=secreto
 *
 *   HEXAGEN_TEST_MYSQL="host=127.0.0.1;port=3306;dbname=hexagen_test;charset=utf8mb4"
 *   HEXAGEN_TEST_MYSQL_USER=root HEXAGEN_TEST_MYSQL_PASSWORD=secreto
 *
 *   HEXAGEN_TEST_MARIADB=... (mismo formato que MySQL; subclases *MariadbTest)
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

        // driver de prueba => [variable de entorno, nombre, prefijo PDO]
        $servers = [
            'pgsql'   => ['HEXAGEN_TEST_PGSQL', 'PostgreSQL', 'pgsql'],
            'mysql'   => ['HEXAGEN_TEST_MYSQL', 'MySQL', 'mysql'],
            'mariadb' => ['HEXAGEN_TEST_MARIADB', 'MariaDB', 'mysql'], // MariaDB usa pdo_mysql
        ];
        if (isset($servers[static::$driver])) {
            [$env, $label, $pdoDriver] = $servers[static::$driver];
            $dsn = getenv($env);
            if (!$dsn) {
                static::markTestSkipped("Define $env para probar contra $label.");
            }
            return new \PDO(
                $pdoDriver . ':' . $dsn,
                getenv($env . '_USER') ?: null,
                getenv($env . '_PASSWORD') ?: null,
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
