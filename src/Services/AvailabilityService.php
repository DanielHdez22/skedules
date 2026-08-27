<?php

namespace Crimson\Skedules\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Crimson\Skedules\DataObjects\TimeSlot;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function getAvailableSlots(
        Carbon|string $date,
        int $durationInMinutes,
        array $availabilityRules = [],
        array $existingBookings = [],
        int $bufferInMinutes = 0,
        int $quantity = 1,
    ): Collection {
        $date = $date instanceof Carbon ? $date : Carbon::parse($date);
        $dayOfWeek = $date->dayOfWeek;

        $rules = array_filter($availabilityRules, function (array $rule) use ($dayOfWeek, $date) {
            if (isset($rule['day_of_week']) && $rule['day_of_week'] !== $dayOfWeek) {
                return false;
            }

            if (isset($rule['type']) && $rule['type'] !== 'opening_hours') {
                return false;
            }

            foreach (['valid_from', 'valid_to'] as $key) {
                if (isset($rule[$key]) && $rule[$key]) {
                    $boundary = $rule[$key] instanceof Carbon ? $rule[$key] : Carbon::parse($rule[$key]);
                    if ($key === 'valid_from' && $date->lt($boundary)) {
                        return false;
                    }
                    if ($key === 'valid_to' && $date->gt($boundary)) {
                        return false;
                    }
                }
            }

            return true;
        });

        if (empty($rules)) {
            return collect();
        }

        $slots = collect();

        foreach ($rules as $rule) {
            $start = Carbon::parse($date->toDateString() . ' ' . $rule['start_time']);
            $end = Carbon::parse($date->toDateString() . ' ' . $rule['end_time']);

            $period = CarbonPeriod::create($start, "{$durationInMinutes} minutes", $end);

            foreach ($period as $slotStart) {
                $slotEnd = $slotStart->copy()->addMinutes($durationInMinutes);

                if ($slotEnd->gt($end)) {
                    break;
                }

                $slot = new TimeSlot($slotStart, $slotEnd, available: true);

                if ($this->hasConflict($slot, $existingBookings, $bufferInMinutes)) {
                    continue;
                }

                $slots->push($slot);
            }
        }

        return $slots;
    }

    public function hasConflict(TimeSlot $slot, array $existingBookings, int $bufferInMinutes = 0): bool
    {
        foreach ($existingBookings as $booking) {
            $bookingStart = $this->toCarbon($booking['start'])->subMinutes($bufferInMinutes);
            $bookingEnd = $this->toCarbon($booking['end'])->addMinutes($bufferInMinutes);
            $slotStart = $slot->start;

            if ($slot->overlaps(new TimeSlot($bookingStart, $bookingEnd))) {
                return true;
            }
        }

        return false;
    }

    public function isSlotAvailable(
        TimeSlot $slot,
        array $existingBookings,
        int $bufferInMinutes = 0
    ): bool {
        return !$this->hasConflict($slot, $existingBookings, $bufferInMinutes);
    }

    protected function toCarbon(mixed $value): Carbon
    {
        return $value instanceof Carbon ? $value : Carbon::parse($value);
    }
}