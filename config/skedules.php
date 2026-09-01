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

    // Default buffer between bookings in minutes
    'buffer' => 0,

    // Timezone used to build dates
    'timezone' => 'UTC',

    // Allow overlapping bookings (skips availability and conflict checks)
    'allow_overlaps' => false,

    // Advance booking limit (days)
    'advance_booking_days' => 30,

    // Cancellation policy (hours before booking)
    'cancellation_hours' => 24,

];
