<?php
namespace Tests\Database;

/** Los mismos casos de RelationsTest contra PostgreSQL (se omite sin HEXAGEN_TEST_PGSQL). */
final class RelationsPostgresTest extends RelationsTest
{
    protected static string $driver = 'pgsql';
}
