<?php

namespace Crimson\Skedules\DataObjects;

readonly class Result
{
    public function __construct(
        public bool $success,
        public ?string $bookingId = null,
        public ?string $message = null,
        public array $errors = [],
    ) {}
}
