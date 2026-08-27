<?php

namespace Crimson\Skedules\DataObjects;

class Result
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $bookingId = null,
        public readonly ?string $message = null,
        public readonly array $errors = [],
    ) {}
}
