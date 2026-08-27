<?php

namespace Crimson\Skedules\Services;

use Carbon\Carbon;
use Crimson\Skedules\Enums\Recurrence;

class RecurrenceService
{
    public function expand(
        Carbon $start,
        Carbon $end,
        Recurrence $recurrence = Recurrence::NONE,
        ?int $intervalDays = null,
        ?Carbon $until = null,
        int $maxOccurrences = 100,
    ): array {
        if ($recurrence === Recurrence::NONE) {
            return [['start' => $start, 'end' => $end]];
        }

        $duration = $start->diffInSeconds($end);
        $until ??= $start->copy()->addYear();
        $occurrences = [];

        if ($recurrence === Recurrence::INTERVAL) {
            $interval = max(1, $intervalDays ?? 1);

            $cursor = $start->copy();
            while ($cursor->lte($until) && count($occurrences) < $maxOccurrences) {
                $newEnd = $cursor->copy()->addSeconds($duration);
                if ($newEnd->lte($until)) {
                    $occurrences[] = ['start' => $cursor->copy(), 'end' => $newEnd];
                }
                $cursor->addDays($interval);
            }

            return $occurrences;
        }

        $step = match ($recurrence) {
            Recurrence::DAILY => fn (Carbon $c) => $c->addDay(),
            Recurrence::BIWEEKLY => fn (Carbon $c) => $c->addWeeks(2),
            Recurrence::WEEKLY => fn (Carbon $c) => $c->addWeek(),
            Recurrence::MONTHLY => fn (Carbon $c) => $c->addMonth(),
            Recurrence::QUARTERLY => fn (Carbon $c) => $c->addMonths(3),
            Recurrence::YEARLY => fn (Carbon $c) => $c->addYear(),
            default => null,
        };

        if (!$step) {
            return [['start' => $start, 'end' => $end]];
        }

        $cursor = $start->copy();
        while ($cursor->lte($until) && count($occurrences) < $maxOccurrences) {
            $newEnd = $cursor->copy()->addSeconds($duration);
            if ($newEnd->lte($until)) {
                $occurrences[] = ['start' => $cursor->copy(), 'end' => $newEnd];
            }
            $step($cursor);
        }

        return $occurrences;
    }

    public function nextOccurrence(
        Carbon $start,
        Carbon $end,
        Recurrence $recurrence = Recurrence::NONE,
        ?int $intervalDays = null,
        ?Carbon $after = null,
    ): ?array {
        $after ??= Carbon::now();

        foreach ($this->expand($start, $end, $recurrence, $intervalDays) as $occurrence) {
            if ($occurrence['start']->gt($after)) {
                return $occurrence;
            }
        }

        return null;
    }
}