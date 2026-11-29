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

    public function test_rangos_pasos_y_listas(): void
    {
        $task = new ScheduledTask(fn() => null);

        // Lunes a viernes a las 9:00 (2026-01-05 es lunes, 2026-01-10 sábado).
        $task->cron('0 9 * * 1-5');
        $this->assertTrue($task->isDue($this->at('2026-01-05 09:00')));
        $this->assertTrue($task->isDue($this->at('2026-01-09 09:00')));
        $this->assertFalse($task->isDue($this->at('2026-01-10 09:00')));

        // Rango con paso: minutos 0, 10, 20, 30.
        $task->cron('0-30/10 * * * *');
        $this->assertTrue($task->isDue($this->at('2026-01-05 09:20')));
        $this->assertFalse($task->isDue($this->at('2026-01-05 09:40')));
        $this->assertFalse($task->isDue($this->at('2026-01-05 09:15')));

        // "5/10": desde el minuto 5 cada 10 (antes se trataba como */10).
        $task->cron('5/10 * * * *');
        $this->assertTrue($task->isDue($this->at('2026-01-05 09:05')));
        $this->assertTrue($task->isDue($this->at('2026-01-05 09:55')));
        $this->assertFalse($task->isDue($this->at('2026-01-05 09:10')));

        // Lista con rango y valor suelto.
        $task->cron('0 8-10,18 * * *');
        $this->assertTrue($task->isDue($this->at('2026-01-05 09:00')));
        $this->assertTrue($task->isDue($this->at('2026-01-05 18:00')));
        $this->assertFalse($task->isDue($this->at('2026-01-05 12:00')));

        // 7 también es domingo (2026-01-11).
        $task->cron('0 0 * * 7');
        $this->assertTrue($task->isDue($this->at('2026-01-11 00:00')));
    }

    public function test_expresion_invalida_lanza(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new ScheduledTask(fn() => null))->cron('*/0 * * * *')->isDue($this->at('2026-01-05 09:00'));
    }
}
