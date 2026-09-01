<div align="center">

# ⚡ Skedules

### The Universal Booking Engine for Laravel

[![PHP Version](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10%20%7C%2011%20%7C%2012-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![MIT License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)
[![Packagist](https://img.shields.io/badge/Packagist-crimson%2Fskedules-orange?style=for-the-badge&logo=packagist&logoColor=white)](https://packagist.org)

</div>

---

## 📦 Installation

```bash
composer require crimson/skedules
```

No migrations, no models, no database schema. Skedules is a **pure-logic** library: it computes, validates, prices, and structures booking data. **Your app persists** — Skedules gives you everything you need to save.

---

## 🚀 Quick Start

### 1. Query Availability

Feed Skedules your availability rules and existing bookings as plain data, and it returns the bookable slots:

```php
use Crimson\Skedules\Facades\Skedules;

$slots = Skedules::for($doctor)
    ->availability()
    ->forDate('2025-01-15')
    ->duration(60)                       // slot length in minutes
    ->buffer(15)                         // buffer between bookings
    ->withAvailabilityRules($doctor->availabilityRules)   // host provides data
    ->withExistingBookings($doctor->bookingsForDay(...))  // host provides data
    ->get();                             // Collection<TimeSlot>
```

### 2. Build a Booking (validated + priced proposal)

```php
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;

$proposal = Skedules::for($doctor)
    ->named('Patient A - Consultation')
    ->booking()
    ->ofType(Type::APPOINTMENT)
    ->withDurationMode(DurationMode::TIME_SLOT)
    ->forDate('2025-01-15')
    ->addPeriod('10:00', '11:00')
    ->withAvailabilityRules($doctor->availabilityRules)
    ->withExistingBookings($doctor->bookingsForDay(...))
    ->withBasePrice(500, 'MXN')
    ->withPricingRules($doctor->pricingRules)
    ->forCustomer($patient->id)
    ->save();                            // BookingProposal

if ($proposal->isValid()) {
    $patient->bookings()->create($proposal->toArray());   // you persist
}
```

`BookingProposal` carries: validated `start`/`end`, `status`, `availableSlots`, `conflicts`, `pricing`, and `errors` — everything to persist or to show the user.

### 3. Temporary Holds, Cancellations, and Modifications

```php
// Hold a slot 20 minutes while the customer pays
$hold = Skedules::for($room)
    ->hold(20)
    ->ofType(Type::STAY)
    ->withDurationMode(DurationMode::OVERNIGHT)
    ->forDate('2025-03-10')
    ->addPeriod('15:00', '11:00')
    ->withAvailabilityRules($room->availabilityRules)
    ->save();                            // HoldProposal (has expiresAt, status HoldStatus::ACTIVE)

// Validate a cancellation against the policy
$cancel = Skedules::for($room)
    ->cancel($bookingId)
    ->cancellationPolicy(24)             // 24h notice required
    ->forDate($booking->starts_at)
    ->save();                            // CancellationProposal

// Modify a booking to a new slot. The source booking is excluded from
// conflict checks, and the proposal carries a Reschedule in its metadata.
$reschedule = Skedules::for($booking->resource)
    ->modify($booking->id)
    ->ofType(Type::STAY)
    ->withDurationMode(DurationMode::OVERNIGHT)
    ->forDate('2025-03-11')
    ->addPeriod('15:00', '11:00')
    ->withAvailabilityRules($room->availabilityRules)
    ->withExistingBookings($room->bookingsForDay(...))
    ->save();                            // BookingProposal
// $reschedule->metadata['reschedule'] → Reschedule(bookingId, newStart, newEnd)
```

### 4. Booking Rules (as data)

```php
Skedules::for($room)
    ->rules()
    ->withMinCapacity(1)
    ->withMaxCapacity(4)
    ->withParking(true)
    ->withMinDuration(60)
    ->withMaxDuration(1440)
    ->advanceBooking(24, 720)
    ->cancellationPolicy(24, true)
    ->save();                            // array — structured rules to persist
```

### 5. Dynamic Pricing

```php
use Crimson\Skedules\Enums\ModifierType;

// 20% surcharge during summer, then -15 flat for early birds
$price = Skedules::for($room)
    ->pricing()
    ->withBasePrice(1000)
    ->withPricingRules([
        ['modifier_type' => 'percentage',   'value' => 20, 'priority' => 2, 'conditions' => ['season' => 'summer']],
        ['modifier_type' => 'flat',          'value' => -15, 'priority' => 1, 'conditions' => ['days_before' => 14]],
    ])
    ->withContext(['season' => 'summer', 'days_before' => 14])
    ->save();                            // array: base, quantity, total, applied
```

Supported modifiers: `FLAT`, `PERCENTAGE`, `FIXED_OVERRIDE`

---

## 🏷️ Booking Types

| Type | Use Case | Allowed Duration Modes |
|---|---|---|
| `SERVICE` | Barber shop, cleaning, maintenance | `TIME_SLOT` |
| `STAY` | Hotels, Airbnb, rentals | `FULL_DAY`, `OVERNIGHT` |
| `APPOINTMENT` | Medical, consultations, meetings | `TIME_SLOT` |
| `EVENT` | Conferences, parties, workshops | `FULL_DAY`, `HALF_DAY` |
| `RENTAL` | Equipment, vehicles, tools | `TIME_SLOT`, `FULL_DAY` |
| `COURSE` | Courses, training sessions | `TIME_SLOT`, `HALF_DAY` |
| `RESERVATION` | Restaurants, tables, courts | `TIME_SLOT` |

---

## 🔄 Booking Status

| Status | Meaning |
|---|---|
| `PENDING` | Waiting for confirmation |
| `HOLD` | Payment in process (locked) |
| `CONFIRMED` | Approved |
| `CHECKED_IN` | In active use |
| `CHECKED_OUT` | Completed |
| `CANCELLED` | Cancelled |
| `NO_SHOW` | Didn't show up |
| `EXPIRED` | Hold expired without payment |
| `REFUNDED` | Cancelled after payment |

Each proposal ships its state: `BookingProposal->status` defaults to `Status::PENDING`, and `HoldProposal->status` to `HoldStatus::ACTIVE` (check `->isExpired()` to test a hold's lifetime).

---

## ⏰ Recurrence Patterns

Skedules expands recurrence into concrete date ranges — you persist the occurrences.

Pull the occurrences directly from the service:

```php
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Services\RecurrenceService;

$occurrences = (new RecurrenceService())->expand(
    Carbon::parse('2025-01-06 18:00'),
    Carbon::parse('2025-01-06 19:30'),
    Recurrence::WEEKLY,
    until: Carbon::parse('2025-06-30'),
);
```

Or let the builder expand for you. `->to()` sets the expansion window, and the
proposal carries every concrete slot in `occurrences`:

```php
$proposal = Skedules::for($gym)
    ->named('Weekly Yoga Class')
    ->booking()
    ->ofType(Type::COURSE)
    ->withDurationMode(DurationMode::TIME_SLOT)
    ->forDate('2025-01-06')
    ->weekly([1])                        // every Monday
    ->addPeriod('18:00', '19:30')
    ->to('2025-06-30')
    ->save();                            // BookingProposal
// $proposal->occurrences → every Monday 18:00–19:30 through 2025-06-30

// An every-N-days series uses interval():
$series = Skedules::for($gym)
    ->booking()
    ->ofType(Type::COURSE)
    ->withDurationMode(DurationMode::TIME_SLOT)
    ->forDate('2025-01-06')
    ->interval(3)
    ->addPeriod('18:00', '19:30')
    ->to('2025-02-01')
    ->save();
// $series->occurrences → every 3 days from 2025-01-06 to 2025-02-01
```

Without `->to()`, expansion caps at one year ahead (100 occurrences max).

Recurrence enums: `NONE`, `DAILY`, `BIWEEKLY`, `WEEKLY`, `MONTHLY`, `QUARTERLY`, `YEARLY`, `INTERVAL` (uses `recurrenceInterval`).

---

## ⚙️ Configuration

Publish the config to tune global defaults — it only kicks in when the builder
doesn't get an explicit value:

```bash
php artisan vendor:publish --tag=skedules-config
```

```php
// config/skedules.php
'default_duration' => 60,        // availability slot length in minutes
'buffer' => 0,                   // minutes between bookings
'timezone' => 'UTC',             // timezone used to build dates
'allow_overlaps' => false,       // true skips availability/conflict checks
'advance_booking_days' => 30,    // reject bookings farther than this ahead
'cancellation_hours' => 24,      // default cancellation notice policy
```

Everything explicit still wins: `->duration(45)` beats `default_duration`, and
`->cancellationPolicy(12)` beats `cancellation_hours`.

---

## 📚 Architecture

```
src/
├── Contracts/          # Bookable trait
├── DataObjects/        # Request, BookingProposal, TimeSlot, HoldProposal...
├── Enums/              # Status, Type, DurationMode, Recurrence, ModifierType...
├── Facades/            # Skedules facade
├── Fluent/             # Fluent builder for chainable API
└── Services/           # Pure logic: Availability, Validation, Pricing, Recurrence
```

### Services (use them directly or via the builder)

| Service | Responsibility |
|---|---|
| `AvailabilityService` | Computes available slots from rules + existing bookings + buffers |
| `ValidationService` | Validates duration/type compatibility, capacity, lead times |
| `PricingService` | Applies pricing modifiers (flat, %, override) with conditions |
| `RecurrenceService` | Expands recurrence patterns into concrete occurrences |

---

## 🧩 Extending with the Bookable Trait

The trait is optional — it gives your model sensible booking defaults. Override what you need:

```php
use Crimson\Skedules\Contracts\Bookable;

class HotelRoom extends Model
{
    use Bookable;

    public function allowsOvernight(): bool
    {
        return true;
    }

    public function maxCapacity(): int
    {
        return 4;
    }
}
```

---

## 📄 License

MIT License — see [LICENSE](LICENSE) for details.

---

<div align="center">

**Built with ⚡ by [Daniel](https://github.com/DanielHdez22)**

</div>