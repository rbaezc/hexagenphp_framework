<?php
namespace HexaGen\Core\Queue\Drivers;

use HexaGen\Core\Queue\Job;
use HexaGen\Core\Log\Logger;

/** Runs the job immediately in the same process. Ideal for development. */
class SyncQueue
{
    public function push(Job $job): void
    {
        try {
            $job->handle();
        } catch (\Throwable $e) {
            $job->failed($e);
            (new Logger())->error('Job sync fallido: ' . get_class($job), [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
