<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;

class TimeSlot
{
    public function __construct(
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly bool $available = true,
        public readonly ?string $resourceId = null,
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
