<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;

class Reschedule
{
    public function __construct(
        public readonly string $bookingId,
        public readonly Carbon $newStart,
        public readonly Carbon $newEnd,
    ) {}

    public function toArray(): array
    {
        return [
            'booking_id' => $this->bookingId,
            'new_start' => $this->newStart->toDateTimeString(),
            'new_end' => $this->newEnd->toDateTimeString(),
        ];
    }
}
