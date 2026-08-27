<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;

readonly class TimeSlot
{
    public function __construct(
        public Carbon $start,
        public Carbon $end,
        public bool $available = true,
        public ?string $resourceId = null,
    ) {}

    public function overlaps(TimeSlot $other): bool
    {
        return $this->start->lt($other->end) && $this->end->gt($other->start);
    }

    public function durationInMinutes(): int
    {
        return $this->start->diffInMinutes($this->end);
    }
}
