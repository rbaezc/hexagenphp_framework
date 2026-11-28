<?php
namespace Tests\Queue;

/** Los mismos casos de DatabaseQueueTest contra MariaDB (se omite sin HEXAGEN_TEST_MARIADB). */
final class DatabaseQueueMariadbTest extends DatabaseQueueTest
{
    protected static string $driver = 'mariadb';
}
