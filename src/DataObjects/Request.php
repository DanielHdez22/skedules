<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Enums\Type;

class Request
{
    public function __construct(
        public readonly Type $type,
        public readonly DurationMode $durationMode,
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly string $resourceId,
        public readonly string $customerId,
        public readonly int $quantity = 1,
        public readonly Recurrence $recurrence = Recurrence::NONE,
        public readonly ?int $recurrenceInterval = null,
        public readonly array $metadata = [],
    ) {}
}
