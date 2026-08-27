<?php

namespace Crimson\Skedules\Fluent;

use Carbon\Carbon;
use Crimson\Skedules\DataObjects\BookingProposal;
use Crimson\Skedules\DataObjects\CancellationProposal;
use Crimson\Skedules\DataObjects\HoldProposal;
use Crimson\Skedules\DataObjects\Request;
use Crimson\Skedules\DataObjects\TimeSlot;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\ModifierType;
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Enums\Type;
use Crimson\Skedules\Services\AvailabilityService;
use Crimson\Skedules\Services\PricingService;
use Crimson\Skedules\Services\ValidationService;
use Illuminate\Support\Collection;

class Builder
{
    protected mixed $resource = null;
    protected ?string $resourceId = null;
    protected ?string $name = null;
    protected ?string $action = null;
    protected ?Type $type = null;
    protected ?DurationMode $durationMode = null;
    protected ?Carbon $dateFrom = null;
    protected ?Carbon $dateTo = null;
    protected array $periods = [];
    protected array $daysOfWeek = [];
    protected array $preferences = [];
    protected ?int $quantity = null;
    protected ?int $baseAmount = null;
    protected ?string $currency = null;
    protected ?string $reason = null;
    protected ?Recurrence $recurrence = null;
    protected ?int $recurrenceInterval = null;
    protected ?ModifierType $modifierType = null;
    protected ?int $modifierValue = null;
    protected ?array $conditions = null;
    protected ?int $priority = null;
    protected ?int $holdMinutes = null;
    protected ?int $duration = null;
    protected ?int $buffer = null;
    protected int $pricePerHour = 0;

    protected array $calculatedArray = [];

    protected array $availabilityRules = [];
    protected array $existingBookings = [];
    protected array $validationRules = [];
    protected array $pricingRules = [];
    protected array $context = [];

    protected array $services = [];

    public function __construct(mixed $resource = null)
    {
        $this->resource = $resource;
        $this->resourceId = is_object($resource) && method_exists($resource, 'getKey')
            ? (string) $resource->getKey()
            : null;

        $this->services = [
            'availability' => new AvailabilityService(),
            'validation' => new ValidationService(),
            'pricing' => new PricingService(),
        ];
    }

    public function named(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function forResourceId(string $resourceId): static
    {
        $this->resourceId = $resourceId;
        return $this;
    }

    public function availability(): static
    {
        $this->action = 'availability';
        return $this;
    }

    public function blocked(): static
    {
        $this->action = 'blocked';
        return $this;
    }

    public function overtime(): static
    {
        $this->action = 'overtime';
        return $this;
    }

    public function booking(): static
    {
        $this->action = 'booking';
        return $this;
    }

    public function modify(string $bookingId): static
    {
        $this->action = 'modify';
        $this->calculatedArray['booking_id'] = $bookingId;
        return $this;
    }

    public function cancel(string $bookingId): static
    {
        $this->action = 'cancel';
        $this->calculatedArray['booking_id'] = $bookingId;
        return $this;
    }

    public function hold(int $minutes = 15): static
    {
        $this->action = 'hold';
        $this->holdMinutes = $minutes;
        return $this;
    }

    public function pricing(): static
    {
        $this->action = 'pricing';
        return $this;
    }

    public function rules(): static
    {
        $this->action = 'rules';
        return $this;
    }

    public function ofType(Type $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function withDurationMode(DurationMode $mode): static
    {
        $this->durationMode = $mode;
        return $this;
    }

    public function forYear(int $year): static
    {
        $this->dateFrom = Carbon::create($year, 1, 1);
        $this->dateTo = Carbon::create($year, 12, 31);
        return $this;
    }

    public function forDate(Carbon|string $date): static
    {
        $this->dateFrom = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        return $this;
    }

    public function from(string|int $date): static
    {
        $this->dateFrom = is_int($date)
            ? Carbon::createFromDate($date, 1, 1)
            : Carbon::parse($date);
        return $this;
    }

    public function to(string|int $date): static
    {
        $this->dateTo = is_int($date)
            ? Carbon::createFromDate($date, 12, 31)
            : Carbon::parse($date);
        return $this;
    }

    public function addPeriod(string $start, string $end): static
    {
        $this->periods[] = ['start' => $start, 'end' => $end];
        return $this;
    }

    public function duration(int $minutes): static
    {
        $this->duration = $minutes;
        return $this;
    }

    public function buffer(int $minutes): static
    {
        $this->buffer = $minutes;
        return $this;
    }

    public function weekly(array $days): static
    {
        $this->recurrence = Recurrence::WEEKLY;
        $this->daysOfWeek = $days;
        return $this;
    }

    public function daily(): static
    {
        $this->recurrence = Recurrence::DAILY;
        return $this;
    }

    public function monthly(): static
    {
        $this->recurrence = Recurrence::MONTHLY;
        return $this;
    }

    public function biweekly(): static
    {
        $this->recurrence = Recurrence::BIWEEKLY;
        return $this;
    }

    public function quarterly(): static
    {
        $this->recurrence = Recurrence::QUARTERLY;
        return $this;
    }

    public function yearly(): static
    {
        $this->recurrence = Recurrence::YEARLY;
        return $this;
    }

    public function interval(int $days): static
    {
        $this->recurrence = Recurrence::INTERVAL;
        $this->recurrenceInterval = $days;
        return $this;
    }

    public function forCustomer(string $customerId): static
    {
        $this->context['customer_id'] = $customerId;
        return $this;
    }

    public function withPreference(string $key, mixed $value): static
    {
        $this->preferences[$key] = $value;
        return $this;
    }

    public function withReason(string $reason): static
    {
        $this->reason = $reason;
        return $this;
    }

    public function quantity(int $quantity): static
    {
        $this->quantity = $quantity;
        return $this;
    }

    public function as(ModifierType $type, int $value): static
    {
        $this->modifierType = $type;
        $this->modifierValue = $value;
        return $this;
    }

    public function withConditions(array $conditions): static
    {
        $this->conditions = $conditions;
        return $this;
    }

    public function atPriority(int $priority): static
    {
        $this->priority = $priority;
        return $this;
    }

    public function withMinCapacity(int $min): static
    {
        $this->validationRules['min_capacity'] = $min;
        return $this;
    }

    public function withMaxCapacity(int $max): static
    {
        $this->validationRules['max_capacity'] = $max;
        return $this;
    }

    public function withParking(bool $required = true): static
    {
        $this->validationRules['requires_parking'] = $required;
        return $this;
    }

    public function withMinDuration(int $minutes): static
    {
        $this->validationRules['min_duration'] = $minutes;
        return $this;
    }

    public function withMaxDuration(int $minutes): static
    {
        $this->validationRules['max_duration'] = $minutes;
        return $this;
    }

    public function advanceBooking(int $minHours, ?int $maxHours = null): static
    {
        $this->validationRules['advance_booking_min'] = $minHours;
        $this->validationRules['advance_booking_max'] = $maxHours;
        return $this;
    }

    public function cancellationPolicy(int $hoursBefore, bool $cancellable = true): static
    {
        $this->validationRules['cancellation_hours'] = $hoursBefore;
        $this->validationRules['is_cancellable'] = $cancellable;
        return $this;
    }

    public function withAvailabilityRules(array $rules): static
    {
        $this->availabilityRules = $rules;
        return $this;
    }

    public function withExistingBookings(array $bookings): static
    {
        $this->existingBookings = $bookings;
        return $this;
    }

    public function withValidationRules(array $rules): static
    {
        $this->validationRules = array_merge($this->validationRules, $rules);
        return $this;
    }

    public function withBasePrice(int $amount, string $currency = 'USD'): static
    {
        $this->baseAmount = $amount;
        $this->currency = $currency;
        return $this;
    }

    public function pricePerHour(int $amount): static
    {
        $this->pricePerHour = $amount;
        $this->baseAmount = $amount;
        return $this;
    }

    public function withPricingRules(array $rules): static
    {
        $this->pricingRules = $rules;
        return $this;
    }

    public function withContext(array $context): static
    {
        $this->context = array_merge($this->context, $context);
        return $this;
    }

    public function get(): mixed
    {
        return $this->build();
    }

    public function save(): mixed
    {
        return $this->build();
    }

    protected function build(): mixed
    {
        return match ($this->action) {
            'availability' => $this->buildAvailability(),
            'blocked' => $this->buildBlocked(),
            'overtime' => $this->buildOvertime(),
            'booking' => $this->buildBooking(),
            'hold' => $this->buildHold(),
            'pricing' => $this->buildPricing(),
            'rules' => $this->buildRules(),
            'modify' => $this->buildModify(),
            'cancel' => $this->buildCancellation(),
            default => null,
        };
    }

    protected function buildAvailability(): Collection
    {
        $duration = $this->duration ?? 60;
        $buffer = $this->buffer ?? 0;

        return $this->services['availability']->getAvailableSlots(
            $this->dateFrom ?? now(),
            $duration,
            $this->availabilityRules,
            $this->existingBookings,
            $buffer,
            $this->quantity ?? 1,
        );
    }

    protected function buildBlocked(): array
    {
        $period = $this->periods[0] ?? null;

        return array_filter([
            'resource_id' => $this->resourceId,
            'name' => $this->name,
            'type' => 'blocked_period',
            'starts_at' => $this->dateFrom?->toDateTimeString(),
            'ends_at' => $this->dateTo?->toDateTimeString(),
            'start_time' => $period['start'] ?? null,
            'end_time' => $period['end'] ?? null,
            'days_of_week' => $this->daysOfWeek ?: null,
            'reason' => $this->reason,
        ], fn ($value) => $value !== null);
    }

    protected function buildOvertime(): array
    {
        $period = $this->periods[0] ?? null;

        return array_filter([
            'resource_id' => $this->resourceId,
            'name' => $this->name,
            'type' => 'overtime',
            'start_time' => $period['start'] ?? null,
            'end_time' => $period['end'] ?? null,
            'days_of_week' => $this->daysOfWeek ?: null,
            'valid_from' => $this->dateFrom?->toDateString(),
            'valid_to' => $this->dateTo?->toDateString(),
        ], fn ($value) => $value !== null);
    }

    protected function buildBooking(): BookingProposal
    {
        if (empty($this->periods)) {
            return new BookingProposal(
                type: $this->type ?? Type::SERVICE,
                durationMode: $this->durationMode ?? DurationMode::TIME_SLOT,
                start: $this->dateFrom ?? now(),
                end: $this->dateTo ?? now(),
                errors: ['At least one period is required'],
            );
        }

        return $this->applyPeriodToProposal(
            new BookingProposal(
                type: $this->type ?? Type::SERVICE,
                durationMode: $this->durationMode ?? DurationMode::TIME_SLOT,
                start: $this->dateFrom ?? now(),
                end: $this->dateTo ?? now(),
                resourceId: $this->resourceId,
                customerId: $this->context['customer_id'] ?? null,
                quantity: $this->quantity ?? 1,
                recurrence: $this->recurrence ?? Recurrence::NONE,
                recurrenceInterval: $this->recurrenceInterval,
                metadata: $this->context,
                preferences: $this->preferences,
            )
        );
    }

    protected function buildHold(): HoldProposal
    {
        if (empty($this->periods)) {
            return new HoldProposal(
                type: $this->type ?? Type::SERVICE,
                durationMode: $this->durationMode ?? DurationMode::TIME_SLOT,
                start: now(),
                end: now(),
                expiresAt: now()->addMinutes($this->holdMinutes ?? 15),
                errors: ['At least one period is required'],
            );
        }

        return $this->applyPeriodToProposal(
            new HoldProposal(
                type: $this->type ?? Type::SERVICE,
                durationMode: $this->durationMode ?? DurationMode::TIME_SLOT,
                start: $this->dateFrom ?? now(),
                end: $this->dateTo ?? now(),
                expiresAt: now()->addMinutes($this->holdMinutes ?? 15),
                resourceId: $this->resourceId,
                customerId: $this->context['customer_id'] ?? null,
                quantity: $this->quantity ?? 1,
            )
        );
    }

    protected function buildPricing(): array
    {
        $context = $this->context;
        if ($this->type) {
            $context['type'] = $this->type->value;
        }

        $duration = $this->dateFrom && $this->dateTo
            ? (int) $this->dateFrom->diffInMinutes($this->dateTo)
            : null;

        if ($this->pricePerHour) {
            $context['price_per_hour'] = true;
        }

        return $this->services['pricing']->calculate(
            $this->baseAmount ?? 0,
            $this->quantity ?? 1,
            $duration,
            $this->pricingRules,
            $context,
        );
    }

    protected function buildRules(): array
    {
        return array_filter(array_merge($this->validationRules, [
            'resource_id' => $this->resourceId,
            'name' => $this->name,
        ]), fn ($value) => $value !== null);
    }

    protected function buildModify(): BookingProposal
    {
        $bookingId = $this->calculatedArray['booking_id'] ?? null;
        $errors = [];

        if (!$bookingId) {
            $errors[] = 'Booking id is required';
        }

        $proposal = $this->buildBooking();
        $errors = array_merge($errors, $proposal->errors);

        $proposal->metadata['modified_booking_id'] = $bookingId;
        $proposal->errors = $errors;

        return $proposal;
    }

    protected function buildCancellation(): CancellationProposal
    {
        $bookingId = $this->calculatedArray['booking_id'] ?? null;
        $errors = [];

        if (!$bookingId) {
            $errors[] = 'Booking id is required';
        }

        $cancellable = $this->validationRules['is_cancellable'] ?? true;
        $cancellationHours = $this->validationRules['cancellation_hours'] ?? null;
        $policy = null;

        if ($cancellable === false) {
            $errors[] = 'Cancellation not allowed for this resource';
        }

        if ($cancellable && $cancellationHours && $this->dateFrom) {
            $hoursAhead = (int) now()->diffInHours($this->dateFrom, false);

            if ($hoursAhead < $cancellationHours) {
                $errors[] = "Cancellation requires at least {$cancellationHours} hours notice";
            }

            $policy = "Cancellation allowed up to {$cancellationHours} hours before start";
        }

        return new CancellationProposal(
            bookingId: $bookingId ?? '',
            cancellable: $cancellable && empty($errors),
            policy: $policy,
            reason: $this->reason,
            errors: $errors,
        );
    }

    protected function applyPeriodToProposal(mixed $proposal): mixed
    {
        $period = $this->periods[0];
        $baseDate = $this->dateFrom ?? now();

        $proposal->start = Carbon::parse($baseDate->toDateString() . ' ' . $period['start']);
        $proposal->end = Carbon::parse($proposal->start->toDateString() . ' ' . $period['end']);

        $errors = $this->services['validation']->validate(new \Crimson\Skedules\DataObjects\Request(
            type: $proposal->type,
            durationMode: $proposal->durationMode,
            start: $proposal->start,
            end: $proposal->end,
            resourceId: $proposal->resourceId ?? '',
            customerId: $proposal->customerId ?? '',
            quantity: $proposal->quantity,
        ), $this->validationRules, $this->availabilityRules);

        $proposal->errors = $errors;

        if ($proposal instanceof BookingProposal) {
            $duration = (int) $proposal->start->diffInMinutes($proposal->end);

            $available = $this->services['availability']->getAvailableSlots(
                $proposal->start,
                $duration,
                $this->availabilityRules,
                $this->existingBookings,
                $this->buffer ?? 0,
                $proposal->quantity,
            );

            $proposal->availableSlots = $available->map(fn ($slot) => [
                'start' => $slot->start->format('H:i'),
                'end' => $slot->end->format('H:i'),
            ])->all();

            $requested = new TimeSlot($proposal->start, $proposal->end);

            $proposal->conflicts = $this->overlappingBookings($requested);

            if ($this->baseAmount !== null || $this->pricePerHour) {
                $context = $this->context;
                if ($this->pricePerHour) {
                    $context['price_per_hour'] = true;
                }

                $proposal->pricing = $this->services['pricing']->calculate(
                    $this->baseAmount ?? 0,
                    $proposal->quantity,
                    $duration,
                    $this->pricingRules,
                    $context,
                );
            }

            $proposal->validationRules = $this->validationRules;
        }

        return $proposal;
    }

    protected function overlappingBookings(TimeSlot $slot): array
    {
        $buffer = $this->buffer ?? 0;
        $overlaps = [];

        foreach ($this->existingBookings as $booking) {
            $start = $booking['start'] instanceof Carbon
                ? $booking['start']
                : Carbon::parse($booking['start']);
            $end = $booking['end'] instanceof Carbon
                ? $booking['end']
                : Carbon::parse($booking['end']);

            $other = new TimeSlot($start->copy()->subMinutes($buffer), $end->copy()->addMinutes($buffer));

            if ($slot->overlaps($other)) {
                $overlaps[] = [
                    'start' => $start->toDateTimeString(),
                    'end' => $end->toDateTimeString(),
                    'id' => $booking['id'] ?? null,
                    'status' => $booking['status'] ?? null,
                ];
            }
        }

        return $overlaps;
    }
}