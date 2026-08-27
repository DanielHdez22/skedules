<?php

namespace Crimson\Skedules\Enums;

enum Status: string
{
    case PENDING = 'pending';
    case HOLD = 'hold';
    case CONFIRMED = 'confirmed';
    case CHECKED_IN = 'checked_in';
    case CHECKED_OUT = 'checked_out';
    case CANCELLED = 'cancelled';
    case NO_SHOW = 'no_show';
    case EXPIRED = 'expired';
    case REFUNDED = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::HOLD => 'Hold',
            self::CONFIRMED => 'Confirmed',
            self::CHECKED_IN => 'Checked In',
            self::CHECKED_OUT => 'Checked Out',
            self::CANCELLED => 'Cancelled',
            self::NO_SHOW => 'No Show',
            self::EXPIRED => 'Expired',
            self::REFUNDED => 'Refunded',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [
            self::PENDING,
            self::HOLD,
            self::CONFIRMED,
            self::CHECKED_IN,
        ]);
    }

    public function isCancellable(): bool
    {
        return in_array($this, [
            self::PENDING,
            self::HOLD,
            self::CONFIRMED,
        ]);
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::CHECKED_OUT,
            self::CANCELLED,
            self::NO_SHOW,
            self::EXPIRED,
            self::REFUNDED,
        ]);
    }
}
