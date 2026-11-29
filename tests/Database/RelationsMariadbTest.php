<?php
namespace Tests\Database;

/** Los mismos casos de RelationsTest contra MariaDB (se omite sin HEXAGEN_TEST_MARIADB). */
final class RelationsMariadbTest extends RelationsTest
{
    protected static string $driver = 'mariadb';
}
