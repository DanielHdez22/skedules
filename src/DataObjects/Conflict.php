<?php

namespace Crimson\Skedules\DataObjects;

use Crimson\Skedules\DataObjects\TimeSlot;

readonly class Conflict
{
    public function __construct(
        public TimeSlot $requested,
        public array $conflictingBookings,
    ) {}
}