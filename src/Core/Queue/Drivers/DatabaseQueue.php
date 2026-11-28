<?php
namespace HexaGen\Core\Queue\Drivers;

use HexaGen\Core\Config;
use HexaGen\Core\Database\DatabaseConnection;
use HexaGen\Core\Database\Grammar;
use HexaGen\Core\Queue\Job;
use HexaGen\Core\Queue\JobPayload;

/**
 * Almacena jobs en la tabla `jobs` de la base de datos.
 * Crea la tabla con: php hexaphp queue:install
 * Corre el worker con: php hexaphp queue:work
 */
class DatabaseQueue
{
    private \PDO $pdo;
    private string $table;

    public function __construct(?\PDO $pdo = null)
    {
        $this->pdo   = $pdo ?? (new DatabaseConnection())->getPdo();
        $this->table = Config::get('queue.drivers.database.table', 'jobs');
    }

    public function push(Job $job, int $delay = 0): void
    {
        $this->pdo->prepare("
            INSERT INTO {$this->wrapped()} (queue, payload, attempts, available_at, created_at)
            VALUES (:queue, :payload, 0, :available_at, :created_at)
        ")->execute([
            ':queue'        => $job->getQueue(),
            ':payload'      => JobPayload::encode($job),
            ':available_at' => time() + $delay,
            ':created_at'   => time(),
        ]);
    }

    /**
     * Reserva el siguiente job disponible. Devuelve null si la cola está vacía.
     *
     * La reserva es un compare-and-set (UPDATE condicionado al reserved_at leído):
     * si dos workers leen el mismo job, solo uno obtiene rowCount() === 1.
     * Funciona igual en SQLite, MySQL/MariaDB y PostgreSQL.
     *
     * Un job reservado hace más de retry_after segundos (worker caído) vuelve a
     * estar disponible.
     */
    public function pop(string $queue = 'default'): ?array
    {
        $retryAfter = (int) Config::get('queue.drivers.database.retry_after', 90);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $now  = time();
            $stmt = $this->pdo->prepare("
                SELECT * FROM {$this->wrapped()}
                WHERE queue = :queue
                  AND available_at <= :now
                  AND (reserved_at IS NULL OR reserved_at <= :expired)
                ORDER BY id ASC
                LIMIT 1
            ");
            $stmt->execute([':queue' => $queue, ':now' => $now, ':expired' => $now - $retryAfter]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            if ($row['reserved_at'] === null) {
                $claim = $this->pdo->prepare("
                    UPDATE {$this->wrapped()}
                    SET reserved_at = :reserved_at, attempts = attempts + 1
                    WHERE id = :id AND reserved_at IS NULL
                ");
                $claim->execute([':reserved_at' => $now, ':id' => $row['id']]);
            } else {
                $claim = $this->pdo->prepare("
                    UPDATE {$this->wrapped()}
                    SET reserved_at = :reserved_at, attempts = attempts + 1
                    WHERE id = :id AND reserved_at = :previous
                ");
                $claim->execute([':reserved_at' => $now, ':id' => $row['id'], ':previous' => $row['reserved_at']]);
            }

            if ($claim->rowCount() === 1) {
                $row['reserved_at'] = $now;
                $row['attempts']    = (int) $row['attempts'] + 1;
                return $row;
            }
            // Otro worker lo reservó primero: probar con el siguiente.
        }

        return null;
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare("DELETE FROM {$this->wrapped()} WHERE id = :id")
            ->execute([':id' => $id]);
    }

    public function release(int $id, int $delay = 0): void
    {
        $this->pdo->prepare("
            UPDATE {$this->wrapped()}
            SET reserved_at = NULL, available_at = :available_at
            WHERE id = :id
        ")->execute([':available_at' => time() + $delay, ':id' => $id]);
    }

    /** Mueve el job a failed_jobs (conservando cola y payload para reintentarlo) y lo elimina de la cola. */
    public function fail(int $id, string $error): void
    {
        $stmt = $this->pdo->prepare("SELECT queue, payload FROM {$this->wrapped()} WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: ['queue' => 'unknown', 'payload' => ''];

        $failedTable = Config::get('queue.failed.table', 'failed_jobs');
        $this->pdo->prepare("
            INSERT INTO {$this->wrapped($failedTable)} (queue, payload, exception, failed_at)
            VALUES (:queue, :payload, :exception, :failed_at)
        ")->execute([
            ':queue'     => $row['queue'],
            ':payload'   => $row['payload'],
            ':exception' => $error,
            ':failed_at' => date('Y-m-d H:i:s'),
        ]);

        $this->delete($id);
    }

    public function createTable(): void
    {
        $driver = Grammar::driver($this->pdo);
        $id     = Grammar::autoIncrementId($driver);
        $int    = $driver === 'sqlite' ? 'INTEGER' : 'BIGINT';

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS {$this->wrapped()} (
                {$id},
                queue        VARCHAR(255) NOT NULL DEFAULT 'default',
                payload      TEXT    NOT NULL,
                attempts     INTEGER NOT NULL DEFAULT 0,
                reserved_at  {$int} NULL,
                available_at {$int} NOT NULL,
                created_at   {$int} NOT NULL
            )
        ");

        $failedTable = Config::get('queue.failed.table', 'failed_jobs');
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS {$this->wrapped($failedTable)} (
                {$id},
                queue      VARCHAR(255) NOT NULL,
                payload    TEXT NOT NULL,
                exception  TEXT NOT NULL,
                failed_at  VARCHAR(19) NOT NULL
            )
        ");
    }

    private function wrapped(?string $table = null): string
    {
        return Grammar::wrapFor($this->pdo, $table ?? $this->table);
    }
}
