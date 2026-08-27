# Examples

Every example assumes a Laravel host app has **already persisted** its own availability rules and bookings. Skedules receives that data through `withAvailabilityRules()`, `withExistingBookings()`, `withPricingRules()`, etc., computes, validates, and returns a ready-to-persist result. The host keeps full control of its schema.

## Available examples

| Example | File | Covers |
|---|---|---|
| Doctor's office | `doctor.php` | Appointments, validation, base price, persistence |
| Hotel | `hotel.php` | Stays, overnight, holds, cancellation policy |
| Recurring course | `recurring-course.php` | Weekly recurrence, expansion via `RecurrenceService` |
| Pricing | `pricing.php` | Seasonality, early-bird discounts, priority ordering |

## Running

These are reference snippets: copy them into your Laravel app, point the data-array helpers at YOUR models and migrations, and adapt field names to your schema.