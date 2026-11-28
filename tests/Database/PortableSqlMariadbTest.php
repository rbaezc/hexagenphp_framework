<?php
namespace Tests\Database;

/** Los mismos casos de PortableSqlTest contra MariaDB (se omite sin HEXAGEN_TEST_MARIADB). */
final class PortableSqlMariadbTest extends PortableSqlTest
{
    protected static string $driver = 'mariadb';
}
