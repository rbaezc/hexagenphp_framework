<?php
namespace Tests\Queue;

/** Los mismos casos de DatabaseQueueTest contra PostgreSQL (se omite sin HEXAGEN_TEST_PGSQL). */
final class DatabaseQueuePostgresTest extends DatabaseQueueTest
{
    protected static string $driver = 'pgsql';
}
