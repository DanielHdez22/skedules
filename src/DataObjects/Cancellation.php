<?php

namespace Crimson\Skedules\DataObjects;

class Cancellation
{
    public function __construct(
        public readonly string $bookingId,
        public readonly ?string $reason = null,
    ) {}
}
