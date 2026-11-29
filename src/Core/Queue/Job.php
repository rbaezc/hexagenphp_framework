<?php
namespace HexaGen\Core\Queue;

/**
 * Base class for all application jobs.
 *
 * Usage:
 *   class EnviarEmailJob extends Job {
 *       public function __construct(private string $to, private string $body) {}
 *
 *       public function handle(): void {
 *           // sending logic
 *       }
 *   }
 *
 *   // Dispatch:
 *   dispatch(new EnviarEmailJob('user@example.com', 'Bienvenido'));
 *   // or on a specific queue:
 *   dispatch(new EnviarEmailJob(...))->onQueue('emails');
 */
abstract class Job
{
    public int    $tries     = 3;
    public int    $timeout   = 60;
    protected string $queue = 'default';

    abstract public function handle(): void;

    public function onQueue(string $queue): static
    {
        $this->queue = $queue;
        return $this;
    }

    public function getQueue(): string
    {
        return $this->queue;
    }

    /** Called when all retry attempts have failed. Override to handle failures. */
    public function failed(\Throwable $e): void {}
}
