<?php
namespace Tests\Database;

/** Los mismos casos de ModelSerializationTest contra MariaDB (se omite sin HEXAGEN_TEST_MARIADB). */
final class ModelSerializationMariadbTest extends ModelSerializationTest
{
    protected static string $driver = 'mariadb';
}
