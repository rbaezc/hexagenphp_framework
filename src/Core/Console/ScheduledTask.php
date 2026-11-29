<?php
namespace HexaGen\Core\Console;

class ScheduledTask
{
    private string $expression  = '* * * * *';
    private string $description = '';

    private \Closure $callback;

    public function __construct(callable $callback)
    {
        $this->callback = \Closure::fromCallable($callback);
    }

    public function setDescription(string $desc): void { $this->description = $desc; }
    public function getCallback(): \Closure             { return $this->callback; }
    public function getDescription(): string            { return $this->description; }
    public function getCron(): string                   { return $this->expression; }
    public function describe(string $desc): static      { $this->description = $desc; return $this; }

    // ── Frequency helpers ────────────────────────────────────────────────

    public function everyMinute(): static              { return $this->cron('* * * * *'); }
    public function everyFiveMinutes(): static         { return $this->cron('*/5 * * * *'); }
    public function everyTenMinutes(): static          { return $this->cron('*/10 * * * *'); }
    public function everyThirtyMinutes(): static       { return $this->cron('*/30 * * * *'); }
    public function hourly(): static                   { return $this->cron('0 * * * *'); }
    public function hourlyAt(int $minute): static      { return $this->cron("$minute * * * *"); }
    public function daily(): static                    { return $this->cron('0 0 * * *'); }
    public function dailyAt(string $time): static
    {
        [$hour, $minute] = explode(':', $time);
        return $this->cron("$minute $hour * * *");
    }
    public function weekly(): static                   { return $this->cron('0 0 * * 0'); }
    public function weeklyOn(int $day, string $time = '0:0'): static
    {
        [$hour, $minute] = explode(':', $time);
        return $this->cron("$minute $hour * * $day");
    }
    public function monthly(): static                  { return $this->cron('0 0 1 * *'); }
    public function monthlyOn(int $day, string $time = '0:0'): static
    {
        [$hour, $minute] = explode(':', $time);
        return $this->cron("$minute $hour $day * *");
    }
    public function cron(string $expression): static
    {
        $this->expression = $expression;
        return $this;
    }

    public function isDue(?\DateTimeImmutable $now = null): bool
    {
        $now ??= new \DateTimeImmutable();
        [$min, $hour, $day, $month, $weekday] = explode(' ', $this->expression);
        $weekdayNow = (int)$now->format('w');
        return $this->matchesCronField($min, (int)$now->format('i'), 0, 59)
            && $this->matchesCronField($hour, (int)$now->format('H'), 0, 23)
            && $this->matchesCronField($day, (int)$now->format('d'), 1, 31)
            && $this->matchesCronField($month, (int)$now->format('m'), 1, 12)
            // 0 and 7 are Sunday.
            && ($this->matchesCronField($weekday, $weekdayNow, 0, 7)
                || ($weekdayNow === 0 && $this->matchesCronField($weekday, 7, 0, 7)));
    }

    /**
     * A cron field: a comma-separated list of "*", "N", "A-B", with an optional
     * "/S" step ("*\/15", "0-30/10", "5/10" = from 5, every 10).
     */
    private function matchesCronField(string $field, int $value, int $min, int $max): bool
    {
        foreach (explode(',', $field) as $part) {
            $step = 1;
            if (str_contains($part, '/')) {
                [$part, $stepText] = explode('/', $part, 2);
                $step = (int)$stepText;
                if ($step < 1) {
                    throw new \InvalidArgumentException("Invalid cron step in '{$field}'.");
                }
            }

            if ($part === '*') {
                [$from, $to] = [$min, $max];
            } elseif (str_contains($part, '-')) {
                [$from, $to] = array_map('intval', explode('-', $part, 2));
            } elseif (is_numeric($part)) {
                $from = (int)$part;
                // "5/10" runs from 5 to the maximum; "5" alone is just 5.
                $to = $step > 1 ? $max : $from;
            } else {
                throw new \InvalidArgumentException("Invalid cron field: '{$field}'.");
            }

            if ($value >= $from && $value <= $to && ($value - $from) % $step === 0) {
                return true;
            }
        }
        return false;
    }
}
