<?php
namespace Tests\Database;

/** Los mismos casos de RelationsTest contra MySQL (se omite sin HEXAGEN_TEST_MYSQL). */
final class RelationsMysqlTest extends RelationsTest
{
    protected static string $driver = 'mysql';
}
