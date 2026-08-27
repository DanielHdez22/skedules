<?php

namespace Crimson\Skedules\Enums;

enum RuleType: string
{
    case OPENING_HOURS = 'opening_hours';
    case BREAK = 'break';
    case BLOCKED_PERIOD = 'blocked_period';
    case OVERTIME = 'overtime';

    public function label(): string
    {
        return match ($this) {
            self::OPENING_HOURS => 'Opening Hours',
            self::BREAK => 'Break',
            self::BLOCKED_PERIOD => 'Blocked Period',
            self::OVERTIME => 'Overtime',
        };
    }
}
