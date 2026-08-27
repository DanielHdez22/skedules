<?php

namespace Crimson\Skedules\Enums;

enum ModifierType: string
{
    case FLAT = 'flat';
    case PERCENTAGE = 'percentage';
    case FIXED_OVERRIDE = 'fixed_override';

    public function label(): string
    {
        return match ($this) {
            self::FLAT => 'Flat',
            self::PERCENTAGE => 'Percentage',
            self::FIXED_OVERRIDE => 'Fixed Override',
        };
    }
}
