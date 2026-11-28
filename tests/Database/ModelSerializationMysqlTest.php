<?php
namespace Tests\Database;

/** Los mismos casos de ModelSerializationTest contra MySQL (se omite sin HEXAGEN_TEST_MYSQL). */
final class ModelSerializationMysqlTest extends ModelSerializationTest
{
    protected static string $driver = 'mysql';
}
