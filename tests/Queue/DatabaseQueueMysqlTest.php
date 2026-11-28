<?php
namespace Tests\Queue;

/** Los mismos casos de DatabaseQueueTest contra MySQL (se omite sin HEXAGEN_TEST_MYSQL). */
final class DatabaseQueueMysqlTest extends DatabaseQueueTest
{
    protected static string $driver = 'mysql';
}
