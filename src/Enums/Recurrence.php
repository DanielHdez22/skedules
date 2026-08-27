<?php

namespace Crimson\Skedules\Enums;

enum Recurrence: string
{
    case NONE = 'none';
    case DAILY = 'daily';
    case BIWEEKLY = 'biweekly';
    case WEEKLY = 'weekly';
    case MONTHLY = 'monthly';
    case QUARTERLY = 'quarterly';
    case YEARLY = 'yearly';
    case INTERVAL = 'interval';

    public function label(): string
    {
        return match ($this) {
            self::NONE => 'None',
            self::DAILY => 'Daily',
            self::BIWEEKLY => 'Biweekly',
            self::WEEKLY => 'Weekly',
            self::MONTHLY => 'Monthly',
            self::QUARTERLY => 'Quarterly',
            self::YEARLY => 'Yearly',
            self::INTERVAL => 'Interval',
        };
    }
}
