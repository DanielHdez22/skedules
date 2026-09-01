<?php

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Enums\Type;
use Crimson\Skedules\Facades\Skedules;
use Crimson\Skedules\Services\RecurrenceService;

// ---------------------------------------------------------------------------
// Recurring course: weekly yoga every Monday for a semester.
// Skedules expands the pattern; YOU persist each occurrence in your tables.
// ---------------------------------------------------------------------------

// Option A: use the RecurrenceService directly to get concrete occurrences
$occurrences = (new RecurrenceService())->expand(
    Carbon::parse('2025-01-06 18:00'),
    Carbon::parse('2025-01-06 19:30'),
    Recurrence::WEEKLY,
    until: Carbon::parse('2025-06-30'),
);

foreach ($occurrences as $occurrence) {
    $gym->sessions()->updateOrCreate([
        'starts_at' => $occurrence['start'],
        'ends_at' => $occurrence['end'],
        'class_id' => $class->id,
    ]);
}

// Option B: build a booking proposal that carries the recurrence metadata
$proposal = Skedules::for($gym)
    ->named('Weekly Yoga Class')
    ->booking()
    ->ofType(Type::COURSE)
    ->withDurationMode(DurationMode::TIME_SLOT)
    ->forDate('2025-01-06')
    ->addPeriod('18:00', '19:30')
    ->interval(7)
    ->to('2025-06-30')
    ->withAvailabilityRules($gym->availabilityRules)
    ->withBasePrice(150, 'MXN')
    ->forCustomer($student->id)
    ->save();

// $proposal->occurrences — the builder expanded the same series into concrete slots

// Custom recurrence: every N days (uses recurrence_interval)
$everyThreeDays = new RecurrenceService();
$occurrences = $everyThreeDays->expand(
    Carbon::parse('2025-03-01 09:00'),
    Carbon::parse('2025-03-01 10:00'),
    Recurrence::INTERVAL,
    intervalDays: 3,
    until: Carbon::parse('2025-03-20'),
);