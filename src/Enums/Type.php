<?php

namespace Crimson\Skedules\Enums;

enum Type: string
{
    case SERVICE = 'service';
    case STAY = 'stay';
    case APPOINTMENT = 'appointment';
    case EVENT = 'event';
    case RENTAL = 'rental';
    case COURSE = 'course';
    case RESERVATION = 'reservation';

    public function label(): string
    {
        return match ($this) {
            self::SERVICE => 'Service',
            self::STAY => 'Stay',
            self::APPOINTMENT => 'Appointment',
            self::EVENT => 'Event',
            self::RENTAL => 'Rental',
            self::COURSE => 'Course',
            self::RESERVATION => 'Reservation',
        };
    }

    public function allowedDurationModes(): array
    {
        return match ($this) {
            self::SERVICE => [DurationMode::TIME_SLOT],
            self::STAY => [DurationMode::FULL_DAY, DurationMode::OVERNIGHT],
            self::APPOINTMENT => [DurationMode::TIME_SLOT],
            self::EVENT => [DurationMode::FULL_DAY, DurationMode::HALF_DAY],
            self::RENTAL => [DurationMode::TIME_SLOT, DurationMode::FULL_DAY],
            self::COURSE => [DurationMode::TIME_SLOT, DurationMode::HALF_DAY],
            self::RESERVATION => [DurationMode::TIME_SLOT],
        };
    }
}
