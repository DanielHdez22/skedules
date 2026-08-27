<?php

namespace Crimson\Skedules\DataObjects;

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;

readonly class SlotFilter
{
    public function __construct(
        public ?Carbon $dateFrom = null,
        public ?Carbon $dateTo = null,
        public ?Type $type = null,
        public ?string $resourceId = null,
        public ?DurationMode $durationMode = null,
        public ?int $durationInMinutes = null,
    ) {}
}
