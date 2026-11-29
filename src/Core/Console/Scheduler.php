<?php
namespace HexaGen\Core\Console;

/**
 * Task Scheduler — defines cron tasks inside the app.
 *
 * The crontab only needs one entry:
 *   * * * * * php /path/to/project/hexaphp schedule:run >> /dev/null 2>&1
 *
 * In a ServiceProvider or in hexaphp (before $application->run()):
 *   Scheduler::call(fn() => Cache::clear())->daily();
 *   Scheduler::command('queue:work')->everyMinute();
 *   Scheduler::job(new GenerateReportJob())->weeklyOn(1, '08:00');
 */
class Scheduler
{
    /** @var ScheduledTask[] */
    private static array $tasks = [];

    public static function call(callable $callback): ScheduledTask
    {
        $task = new ScheduledTask($callback);
        self::$tasks[] = $task;
        return $task;
    }

    public static function command(string $command): ScheduledTask
    {
        $task = new ScheduledTask(function() use ($command) {
            $cli = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(\HexaGen\Core\Application::basePath('hexaphp'));
            passthru("{$cli} {$command}");
        });
        $task->setDescription($command);
        self::$tasks[] = $task;
        return $task;
    }

    public static function job(\HexaGen\Core\Queue\Job $job): ScheduledTask
    {
        $task = new ScheduledTask(fn() => \HexaGen\Core\Queue\QueueManager::push($job));
        $task->setDescription(get_class($job));
        self::$tasks[] = $task;
        return $task;
    }

    public static function getTasks(): array { return self::$tasks; }

    public static function runDue(): void
    {
        $now = new \DateTimeImmutable();
        foreach (self::$tasks as $task) {
            if ($task->isDue($now)) {
                ($task->getCallback())();
            }
        }
    }
}
