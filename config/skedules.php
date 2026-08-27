<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Skedules Configuration
    |--------------------------------------------------------------------------
    |
    | Configure your booking and scheduling preferences here.
    |
    */

    // Default booking duration in minutes
    'default_duration' => 60,

    // Date format for display
    'date_format' => 'Y-m-d H:i',

    // Timezone
    'timezone' => 'UTC',

    // Allow overlapping bookings
    'allow_overlaps' => false,

    // Advance booking limit (days)
    'advance_booking_days' => 30,

    // Cancellation policy (hours before booking)
    'cancellation_hours' => 24,

];
