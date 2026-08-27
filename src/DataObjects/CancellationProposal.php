<?php

namespace Crimson\Skedules\DataObjects;

class CancellationProposal
{
    public function __construct(
        public string $bookingId,
        public bool $cancellable,
        public ?string $policy = null,
        public ?string $reason = null,
        public array $errors = [],
    ) {}

    public function isValid(): bool
    {
        return empty($this->errors) && $this->cancellable;
    }

    public function toArray(): array
    {
        return [
            'booking_id' => $this->bookingId,
            'cancellable' => $this->cancellable,
            'policy' => $this->policy,
            'reason' => $this->reason,
        ];
    }
}