<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;

class SlotFilter
{
    public function __construct(
        public readonly ?Carbon $dateFrom = null,
        public readonly ?Carbon $dateTo = null,
        public readonly ?Type $type = null,
        public readonly ?string $resourceId = null,
        public readonly ?DurationMode $durationMode = null,
        public readonly ?int $durationInMinutes = null,
    ) {}
}
