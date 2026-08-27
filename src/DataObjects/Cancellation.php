<?php

namespace Crimson\Skedules\DataObjects;

readonly class Cancellation
{
    public function __construct(
        public string $bookingId,
        public ?string $reason = null,
    ) {}
}
