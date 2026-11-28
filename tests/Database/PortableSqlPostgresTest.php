<?php
namespace Tests\Database;

/** Los mismos casos de PortableSqlTest contra PostgreSQL (se omite sin HEXAGEN_TEST_PGSQL). */
final class PortableSqlPostgresTest extends PortableSqlTest
{
    protected static string $driver = 'pgsql';
}
