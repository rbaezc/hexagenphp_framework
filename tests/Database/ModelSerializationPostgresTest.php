<?php
namespace Tests\Database;

/** Los mismos casos de ModelSerializationTest contra PostgreSQL (se omite sin HEXAGEN_TEST_PGSQL). */
final class ModelSerializationPostgresTest extends ModelSerializationTest
{
    protected static string $driver = 'pgsql';
}
