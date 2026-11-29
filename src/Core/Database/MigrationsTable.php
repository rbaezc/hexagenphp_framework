<?php
namespace HexaGen\Core\Database;

/**
 * Migrations bookkeeping table, in each engine's syntax.
 * Used by migrate, migrate:status and migrate:rollback.
 */
final class MigrationsTable
{
    public static function ensure(\PDO $pdo): void
    {
        $driver = Grammar::driver($pdo);
        $id     = Grammar::autoIncrementId($driver);
        $ranAt  = Grammar::dateTimeType($driver);

        $pdo->exec("CREATE TABLE IF NOT EXISTS migrations (
            {$id},
            migration VARCHAR(255) NOT NULL,
            batch     INTEGER NOT NULL DEFAULT 1,
            ran_at    {$ranAt} DEFAULT CURRENT_TIMESTAMP
        )");

        // SQLite databases created by older versions may lack these columns.
        if ($driver === 'sqlite') {
            try { $pdo->exec('ALTER TABLE migrations ADD COLUMN batch INTEGER NOT NULL DEFAULT 1'); } catch (\Throwable) {}
            try { $pdo->exec('ALTER TABLE migrations ADD COLUMN ran_at DATETIME DEFAULT CURRENT_TIMESTAMP'); } catch (\Throwable) {}
        }
    }
}
