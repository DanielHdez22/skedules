<?php

namespace Crimson\Skedules\Enums;

enum HoldStatus: string
{
    case ACTIVE = 'active';
    case RELEASED = 'released';
    case CONVERTED = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::RELEASED => 'Released',
            self::CONVERTED => 'Converted',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::RELEASED, self::CONVERTED]);
    }
}
