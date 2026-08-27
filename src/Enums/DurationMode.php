<?php

namespace Crimson\Skedules\Enums;

enum DurationMode: string
{
    case TIME_SLOT = 'time_slot';
    case FULL_DAY = 'full_day';
    case HALF_DAY = 'half_day';
    case OVERNIGHT = 'overnight';

    public function label(): string
    {
        return match ($this) {
            self::TIME_SLOT => 'Time Slot',
            self::FULL_DAY => 'Full Day',
            self::HALF_DAY => 'Half Day',
            self::OVERNIGHT => 'Overnight',
        };
    }
}
