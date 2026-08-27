<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Enums\Type;

readonly class Request
{
    public function __construct(
        public Type $type,
        public DurationMode $durationMode,
        public Carbon $start,
        public Carbon $end,
        public string $resourceId,
        public string $customerId,
        public int $quantity = 1,
        public Recurrence $recurrence = Recurrence::NONE,
        public ?int $recurrenceInterval = null,
        public array $metadata = [],
    ) {}
}
