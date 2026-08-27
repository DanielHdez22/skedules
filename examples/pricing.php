<?php

use Crimson\Skedules\Enums\ModifierType;
use Crimson\Skedules\Facades\Skedules;

// ---------------------------------------------------------------------------
// Dynamic pricing: rules with priority + conditions.
// Higher priority is applied first.
// ---------------------------------------------------------------------------

// Rules stored in YOUR pricing table (shown as plain arrays for clarity):
$pricingRules = [
    // Priority 2 runs first: +20% during summer
    [
        'modifier_type' => ModifierType::PERCENTAGE->value,
        'value' => 20,
        'priority' => 2,
        'conditions' => ['season' => 'summer'],
    ],
    // Priority 1 runs second: -15 flat for early birds
    [
        'modifier_type' => ModifierType::FLAT->value,
        'value' => -15,
        'priority' => 1,
        'conditions' => ['days_before' => 14],
    ],
];

// Compute for a summer booking made 20 days ahead
$price = Skedules::for($room)
    ->pricing()
    ->withBasePrice(1000, 'MXN')
    ->withPricingRules($pricingRules)
    ->withContext(['season' => 'summer', 'days_before' => 20])
    ->save();

// $price = ['base' => 1000, 'quantity' => 1, 'total' => 1185, 'applied' => [...]]

// Alternatively, let the booking build price it automatically:
$proposal = Skedules::for($room)
    ->booking()
    ->ofType(\Crimson\Skedules\Enums\Type::STAY)
    ->withDurationMode(\Crimson\Skedules\Enums\DurationMode::OVERNIGHT)
    ->forDate('2025-07-10')
    ->addPeriod('15:00', '11:00')
    ->withAvailabilityRules($room->availabilityRules)
    ->withBasePrice(1000, 'MXN')
    ->withPricingRules($pricingRules)
    ->withContext(['season' => 'summer'])
    ->save();

// $proposal->pricing['total'] holds the priced amount before persisting.