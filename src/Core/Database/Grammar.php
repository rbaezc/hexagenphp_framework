<?php
namespace HexaGen\Core\Database;

/**
 * SQL rules that change with the database engine.
 *
 * MySQL/MariaDB quote identifiers with backticks; PostgreSQL and SQLite
 * with double quotes (standard SQL). All hand-written SQL in the core
 * must quote tables and columns with these methods.
 */
final class Grammar
{
    public static function driver(\PDO $pdo): string
    {
        return (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
    }

    public static function usesBackticks(string $driver): bool
    {
        return in_array($driver, ['mysql', 'mariadb'], true);
    }

    /**
     * Quotes an identifier ("table", "table.column" or "*").
     * Strips embedded quotes to prevent injection through a column name.
     */
    public static function wrap(string $driver, string $identifier): string
    {
        if ($identifier === '*') {
            return '*';
        }

        $quote = self::usesBackticks($driver) ? '`' : '"';

        return implode('.', array_map(
            static fn (string $part): string => $part === '*'
                ? '*'
                : $quote . str_replace(['`', '"'], '', $part) . $quote,
            explode('.', $identifier)
        ));
    }

    public static function wrapFor(\PDO $pdo, string $identifier): string
    {
        return self::wrap(self::driver($pdo), $identifier);
    }

    /** Lista de columnas citadas: "a", "b", "c". */
    public static function columnList(string $driver, array $columns): string
    {
        return implode(', ', array_map(static fn (string $c): string => self::wrap($driver, $c), $columns));
    }

    /** Auto-increment primary key column for CREATE TABLE. */
    public static function autoIncrementId(string $driver, string $name = 'id'): string
    {
        $column = self::wrap($driver, $name);

        return match ($driver) {
            'pgsql'  => "{$column} BIGSERIAL PRIMARY KEY",
            'sqlite' => "{$column} INTEGER PRIMARY KEY AUTOINCREMENT",
            default  => "{$column} BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY",
        };
    }

    /** Date-time type for hand-written columns. */
    public static function dateTimeType(string $driver): string
    {
        return $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
    }

    /** INSERT that ignores duplicates, in each engine's syntax. */
    public static function insertIgnore(string $driver, string $table, array $columns): string
    {
        $cols         = self::columnList($driver, $columns);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $wrapped      = self::wrap($driver, $table);

        return match ($driver) {
            'sqlite' => "INSERT OR IGNORE INTO {$wrapped} ({$cols}) VALUES ({$placeholders})",
            'pgsql'  => "INSERT INTO {$wrapped} ({$cols}) VALUES ({$placeholders}) ON CONFLICT DO NOTHING",
            default  => "INSERT IGNORE INTO {$wrapped} ({$cols}) VALUES ({$placeholders})",
        };
    }
}
