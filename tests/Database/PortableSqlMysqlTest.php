<?php
namespace Tests\Database;

/** Los mismos casos de PortableSqlTest contra MySQL (se omite sin HEXAGEN_TEST_MYSQL). */
final class PortableSqlMysqlTest extends PortableSqlTest
{
    protected static string $driver = 'mysql';
}
