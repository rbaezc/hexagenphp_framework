<?php
namespace Tests\Console;

use HexaGen\Core\Console\ScheduledTask;
use PHPUnit\Framework\TestCase;

final class ScheduledTaskTest extends TestCase
{
    private function at(string $datetime): \DateTimeImmutable
    {
        return new \DateTimeImmutable($datetime);
    }

    public function test_acepta_cualquier_callable(): void
    {
        $this->assertSame(3, (new ScheduledTask(fn() => 3))->getCallback()());
        $this->assertSame('ABC', (new ScheduledTask('strtoupper'))->getCallback()('abc'));
    }

    public function test_is_due(): void
    {
        $task = (new ScheduledTask(fn() => null));

        $this->assertTrue($task->everyMinute()->isDue($this->at('2026-01-05 13:07')));
        $this->assertTrue($task->everyFiveMinutes()->isDue($this->at('2026-01-05 13:10')));
        $this->assertFalse($task->everyFiveMinutes()->isDue($this->at('2026-01-05 13:11')));
        $this->assertTrue($task->dailyAt('13:07')->isDue($this->at('2026-01-05 13:07')));
        $this->assertFalse($task->dailyAt('13:07')->isDue($this->at('2026-01-05 13:08')));
        $this->assertTrue($task->weeklyOn(1, '8:0')->isDue($this->at('2026-01-05 08:00'))); // lunes
        $this->assertTrue($task->cron('0,30 * * * *')->isDue($this->at('2026-01-05 09:30')));
    }
}
