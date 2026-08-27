<?php

use Carbon\Carbon;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;
use Crimson\Skedules\Facades\Skedules;

// ---------------------------------------------------------------------------
// Hotel: overnight stays, temporary holds and cancellation policy.
// ---------------------------------------------------------------------------

// 1) Hold a room for 20 minutes while the guest pays
$hold = Skedules::for($room)
    ->hold(20)
    ->ofType(Type::STAY)
    ->withDurationMode(DurationMode::OVERNIGHT)
    ->forDate('2025-03-10')
    ->addPeriod('15:00', '11:00')
    ->withAvailabilityRules($room->availabilityRules)
    ->withExistingBookings($room->bookingsFor('2025-03-10', '2025-03-13'))
    ->save();

if ($hold->isValid()) {
    // Persist the hold in YOUR holds table (the expiry is proposed for you)
    $room->holds()->create($hold->toArray());
}

// 2) Confirm the booking once payment succeeds
$proposal = Skedules::for($room)
    ->named('Booking - Suite 101')
    ->booking()
    ->ofType(Type::STAY)
    ->withDurationMode(DurationMode::OVERNIGHT)
    ->forDate('2025-03-10')
    ->addPeriod('15:00', '11:00')
    ->quantity(2)
    ->withAvailabilityRules($room->availabilityRules)
    ->withExistingBookings($room->bookingsFor('2025-03-10', '2025-03-13'))
    ->withBasePrice(2400, 'MXN')
    ->forCustomer($guest->id)
    ->save();

if ($proposal->isValid()) {
    $room->bookings()->create($proposal->toArray());
}

// 3) A guest wants to cancel 2 hours before check-in. Policy: 24h notice.
$cancellation = Skedules::for($room)
    ->cancel($bookingId)
    ->cancellationPolicy(24)
    ->forDate($booking->starts_at)
    ->withReason('Change of plans')
    ->save();

if ($cancellation->isValid()) {
    // Allowed: persist the cancellation in YOUR bookings table.
    $booking->update(['status' => 'cancelled', 'cancelled_at' => Carbon::now()]);
} else {
    // Rejected: $cancellation->errors explains why.
    abort(422, $cancellation->errors);
}