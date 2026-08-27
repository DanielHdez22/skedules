<?php

namespace Crimson\Skedules\Tests\Unit;

use Carbon\Carbon;
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Services\RecurrenceService;
use PHPUnit\Framework\TestCase;

class RecurrenceServiceTest extends TestCase
{
    protected RecurrenceService $service;

    protected function setUp(): void
    {
        $this->service = new RecurrenceService();
    }

    protected function expand(Recurrence $recurrence, array $options = []): array
    {
        return $this->service->expand(
            Carbon::parse('2026-08-31 10:00'),
            Carbon::parse('2026-08-31 11:00'),
            $recurrence,
            ...$options,
        );
    }

    public function test_none_returns_single_occurrence(): void
    {
        $occurrences = $this->expand(Recurrence::NONE);

        $this->assertCount(1, $occurrences);
    }

    public function test_daily_expands_every_day(): void
    {
        $occurrences = $this->expand(Recurrence::DAILY, [
            'until' => Carbon::parse('2026-09-03')->endOfDay(),
        ]);

        $this->assertCount(4, $occurrences);
        $this->assertSame('2026-08-31', $occurrences[0]['start']->toDateString());
        $this->assertSame('2026-09-03', $occurrences[3]['start']->toDateString());
    }

    public function test_weekly_keeps_the_same_weekday(): void
    {
        $occurrences = $this->expand(Recurrence::WEEKLY, [
            'until' => Carbon::parse('2026-09-30'),
        ]);

        $this->assertCount(5, $occurrences);

        foreach ($occurrences as $occurrence) {
            $this->assertSame(1, $occurrence['start']->dayOfWeek, 'Every occurrence must be a Monday');
        }
    }

    public function test_interval_uses_custom_days(): void
    {
        $occurrences = $this->expand(Recurrence::INTERVAL, [
            'intervalDays' => 3,
            'until' => Carbon::parse('2026-09-12'),
        ]);

        $this->assertCount(4, $occurrences);
    }

    public function test_keeps_original_duration_in_every_occurrence(): void
    {
        $occurrences = $this->expand(Recurrence::DAILY, [
            'until' => Carbon::parse('2026-09-01'),
        ]);

        foreach ($occurrences as $occurrence) {
            $this->assertSame(60, (int) $occurrence['start']->diffInMinutes($occurrence['end']));
        }
    }

    public function test_next_occurrence(): void
    {
        $next = $this->service->nextOccurrence(
            Carbon::parse('2026-08-31 10:00'),
            Carbon::parse('2026-08-31 11:00'),
            Recurrence::WEEKLY,
            after: Carbon::parse('2026-09-01'),
        );

        $this->assertNotNull($next);
        $this->assertSame('2026-09-07', $next['start']->toDateString());
    }
}