<?php

use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;
use Crimson\Skedules\Facades\Skedules;

// ---------------------------------------------------------------------------
// Doctor's office: appointment booking with validation and pricing.
// $doctor is any Eloquent model in YOUR app. Skedules never touches the DB.
// ---------------------------------------------------------------------------

$hours = $doctor->availabilityRules() // data from YOUR tables
    ->map(fn ($rule) => [
        'day_of_week' => $rule->day_of_week,
        'start_time' => $rule->start_time,
        'end_time' => $rule->end_time,
        'type' => 'opening_hours',
    ])
    ->all();

$existingBookings = $doctor->bookings()
    ->whereDate('starts_at', '2025-01-15')
    ->get()
    ->map(fn ($booking) => [
        'id' => $booking->id,
        'status' => $booking->status,
        'start' => $booking->starts_at,
        'end' => $booking->ends_at,
    ])
    ->all();

// 1) Let the patient see the available slots
$slots = Skedules::for($doctor)
    ->availability()
    ->forDate('2025-01-15')
    ->duration(60)
    ->buffer(15)
    ->withAvailabilityRules($hours)
    ->withExistingBookings($existingBookings)
    ->get();

// 2) Build a validated, priced booking proposal
$proposal = Skedules::for($doctor)
    ->named('Patient A - Consultation')
    ->booking()
    ->ofType(Type::APPOINTMENT)
    ->withDurationMode(DurationMode::TIME_SLOT)
    ->forDate('2025-01-15')
    ->addPeriod('10:00', '11:00')
    ->withAvailabilityRules($hours)
    ->withExistingBookings($existingBookings)
    ->withBasePrice(500, 'MXN')
    ->withPricingRules($doctor->pricingRules)
    ->forCustomer($patient->id)
    ->withPreference('over_split', true)
    ->save();

if ($proposal->isValid()) {
    // 3) YOU persist with YOUR model. The proposal carries everything.
    $patient->bookings()->create($proposal->toArray());
} else {
    // The errors explain exactly why it was rejected.
    report($proposal->errors);
}