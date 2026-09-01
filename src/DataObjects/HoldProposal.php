<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\HoldStatus;
use Crimson\Skedules\Enums\Type;

class HoldProposal
{
    public function __construct(
        public Type $type,
        public DurationMode $durationMode,
        public Carbon $start,
        public Carbon $end,
        public Carbon $expiresAt,
        public ?string $resourceId = null,
        public ?string $customerId = null,
        public int $quantity = 1,
        public array $errors = [],
        public HoldStatus $status = HoldStatus::ACTIVE,
    ) {}

    public function isValid(): bool
    {
        return empty($this->errors);
    }

    public function isExpired(): bool
    {
        return now()->gt($this->expiresAt);
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'duration_mode' => $this->durationMode->value,
            'start' => $this->start->toDateTimeString(),
            'end' => $this->end->toDateTimeString(),
            'expires_at' => $this->expiresAt->toDateTimeString(),
            'resource_id' => $this->resourceId,
            'customer_id' => $this->customerId,
            'quantity' => $this->quantity,
            'status' => $this->status->value,
        ];
    }
}