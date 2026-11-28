<?php
namespace Tests\Queue;

use HexaGen\Core\Queue\Drivers\DatabaseQueue;
use HexaGen\Core\Queue\Job;
use HexaGen\Core\Queue\JobPayload;
use Tests\Database\DatabaseTestCase;

final class QueueTestJob extends Job
{
    public static array $handled = [];

    // private/protected → serialize() genera bytes NUL (rompía PostgreSQL).
    public function __construct(private string $message = 'hola') {}

    public function handle(): void { self::$handled[] = $this->message; }
    public function message(): string { return $this->message; }
}

/**
 * Driver de cola en base de datos. DatabaseQueuePostgresTest corre los mismos
 * casos en PostgreSQL.
 */
class DatabaseQueueTest extends DatabaseTestCase
{
    protected array $tables = ['jobs', 'failed_jobs'];

    private DatabaseQueue $queue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->queue = new DatabaseQueue($this->pdo);
        $this->queue->createTable();
    }

    public function test_push_y_pop_conservan_el_job_completo(): void
    {
        $this->queue->push((new QueueTestJob("con ñ y \0 nulos"))->onQueue('emails'));

        $this->assertNull($this->queue->pop('default'));
        $row = $this->queue->pop('emails');

        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row['attempts']);
        $job = JobPayload::decode($row['payload']);
        $this->assertInstanceOf(QueueTestJob::class, $job);
        $this->assertSame("con ñ y \0 nulos", $job->message());
        $this->assertSame('emails', $job->getQueue());
    }

    public function test_un_job_reservado_no_se_entrega_dos_veces(): void
    {
        $this->queue->push(new QueueTestJob());

        $this->assertNotNull($this->queue->pop());
        $this->assertNull($this->queue->pop(), 'Otro worker no debe recibir el mismo job.');
    }

    public function test_un_job_reservado_expirado_vuelve_a_estar_disponible(): void
    {
        $this->queue->push(new QueueTestJob());
        $row = $this->queue->pop();

        // Simula un worker caído hace más de retry_after (90 s por defecto).
        $this->pdo->exec('UPDATE jobs SET reserved_at = ' . (time() - 3600));

        $again = $this->queue->pop();
        $this->assertNotNull($again);
        $this->assertSame($row['id'], $again['id']);
        $this->assertSame(2, (int) $again['attempts']);
    }

    public function test_delay_y_release(): void
    {
        $this->queue->push(new QueueTestJob(), delay: 60);
        $this->assertNull($this->queue->pop());

        $this->pdo->exec('UPDATE jobs SET available_at = 0');
        $row = $this->queue->pop();
        $this->queue->release((int) $row['id']);
        $this->assertNotNull($this->queue->pop());
    }

    public function test_fail_conserva_cola_y_payload(): void
    {
        $this->queue->push((new QueueTestJob('x'))->onQueue('reports'));
        $row = $this->queue->pop('reports');
        $this->queue->fail((int) $row['id'], 'boom');

        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn());
        $failed = $this->pdo->query('SELECT * FROM failed_jobs')->fetch();
        $this->assertSame('reports', $failed['queue']);
        $this->assertSame('boom', $failed['exception']);
        $this->assertSame('x', JobPayload::decode($failed['payload'])->message());
    }

    public function test_payload_manipulado_o_sin_firma_se_rechaza(): void
    {
        $payload = JobPayload::encode(new QueueTestJob());
        [$prefix, $body, $sig] = explode(':', $payload);
        $forged = base64_encode(serialize(new QueueTestJob('inyectado')));

        foreach ([
            "$prefix:$forged:$sig",           // cuerpo cambiado, firma vieja
            serialize(new QueueTestJob()),    // formato antiguo sin firma
            'basura',
        ] as $bad) {
            try {
                JobPayload::decode($bad);
                $this->fail('Se aceptó un payload no válido: ' . substr($bad, 0, 30));
            } catch (\RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
