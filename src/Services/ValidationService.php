<?php

namespace Crimson\Skedules\Services;

use Carbon\Carbon;
use Crimson\Skedules\DataObjects\Request;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;

class ValidationService
{
    public function validate(Request $request, array $rules = [], array $availabilityRules = []): array
    {
        $errors = [];

        if (!$this->isDurationModeAllowed($request->type, $request->durationMode)) {
            $allowed = collect($request->type->allowedDurationModes())
                ->map(fn (DurationMode $mode) => $mode->value)
                ->implode(', ');

            $errors[] = "Duration mode '{$request->durationMode->value}' is not allowed for type '{$request->type->value}'. Allowed: {$allowed}";
        }

        if ($request->start->gte($request->end)) {
            $errors[] = 'Start must be before end';
        }

        if (empty($availabilityRules)) {
            $errors[] = 'Resource has no availability rules for the requested period';
        }

        if (isset($rules['min_capacity']) && $request->quantity < $rules['min_capacity']) {
            $errors[] = "Quantity {$request->quantity} is below minimum capacity of {$rules['min_capacity']}";
        }

        if (isset($rules['max_capacity']) && $request->quantity > $rules['max_capacity']) {
            $errors[] = "Quantity {$request->quantity} exceeds maximum capacity of {$rules['max_capacity']}";
        }

        if (isset($rules['min_duration'])) {
            $duration = (int) $request->start->diffInMinutes($request->end);
            if ($duration < $rules['min_duration']) {
                $errors[] = "Duration of {$duration} minutes is below minimum of {$rules['min_duration']}";
            }
        }

        if (isset($rules['max_duration'])) {
            $duration = (int) $request->start->diffInMinutes($request->end);
            if ($duration > $rules['max_duration']) {
                $errors[] = "Duration of {$duration} minutes exceeds maximum of {$rules['max_duration']}";
            }
        }

        if (isset($rules['advance_booking_min'])) {
            $hoursAhead = (int) Carbon::now()->diffInHours($request->start, false);
            if ($hoursAhead < $rules['advance_booking_min']) {
                $errors[] = "Booking must be made at least {$rules['advance_booking_min']} hours in advance";
            }
        }

        if (isset($rules['advance_booking_max'])) {
            $hoursAhead = (int) Carbon::now()->diffInHours($request->start, false);
            if ($hoursAhead > $rules['advance_booking_max']) {
                $errors[] = "Booking cannot be made more than {$rules['advance_booking_max']} hours in advance";
            }
        }

        return $errors;
    }

    public function isValid(Request $request, array $rules = [], array $availabilityRules = []): bool
    {
        return empty($this->validate($request, $rules, $availabilityRules));
    }

    protected function isDurationModeAllowed(Type $type, DurationMode $mode): bool
    {
        return in_array($mode, $type->allowedDurationModes());
    }
}