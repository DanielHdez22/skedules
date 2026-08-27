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
}
