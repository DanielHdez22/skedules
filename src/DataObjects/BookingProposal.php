<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Enums\Status;
use Crimson\Skedules\Enums\Type;

class BookingProposal
{
    public function __construct(
        public Type $type,
        public DurationMode $durationMode,
        public Carbon $start,
        public Carbon $end,
        public ?string $resourceId = null,
        public ?string $customerId = null,
        public int $quantity = 1,
        public Recurrence $recurrence = Recurrence::NONE,
        public ?int $recurrenceInterval = null,
        public array $metadata = [],
        public array $preferences = [],
        public array $availableSlots = [],
        public array $conflicts = [],
        public array $errors = [],
        public ?array $pricing = null,
        public array $validationRules = [],
        public Status $status = Status::PENDING,
        public array $occurrences = [],
    ) {}

    public function isValid(): bool
    {
        return empty($this->errors);
    }

    public function isRecurring(): bool
    {
        return $this->recurrence !== Recurrence::NONE;
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'duration_mode' => $this->durationMode->value,
            'start' => $this->start->toDateTimeString(),
            'end' => $this->end->toDateTimeString(),
            'resource_id' => $this->resourceId,
            'customer_id' => $this->customerId,
            'quantity' => $this->quantity,
            'recurrence' => $this->recurrence->value,
            'recurrence_interval' => $this->recurrenceInterval,
            'status' => $this->status->value,
            'occurrences' => $this->occurrences,
            'metadata' => $this->metadata,
            'preferences' => $this->preferences,
            'pricing' => $this->pricing,
        ];
    }
}