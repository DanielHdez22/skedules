<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;

readonly class Reschedule
{
    public function __construct(
        public string $bookingId,
        public Carbon $newStart,
        public Carbon $newEnd,
    ) {}
}
