<?php

namespace Crimson\Skedules\DataObjects;

use Crimson\Skedules\DataObjects\TimeSlot;

class Conflict
{
    public function __construct(
        public readonly TimeSlot $requested,
        public readonly array $conflictingBookings,
    ) {}
}