<?php

namespace Crimson\Skedules\Contracts;

trait Bookable
{
    public function maxCapacity(): int
    {
        return 1;
    }

    public function allowsOvernight(): bool
    {
        return false;
    }

    public function requiresQuantity(): bool
    {
        return false;
    }

    public function defaultDurationMode(): ?\Crimson\Skedules\Enums\DurationMode
    {
        return null;
    }

    public function defaultBookingType(): ?\Crimson\Skedules\Enums\Type
    {
        return null;
    }
}