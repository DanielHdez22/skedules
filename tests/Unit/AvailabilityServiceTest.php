<?php

namespace Crimson\Skedules\Tests\Unit;

use Crimson\Skedules\Services\AvailabilityService;
use PHPUnit\Framework\TestCase;

class AvailabilityServiceTest extends TestCase
{
    protected AvailabilityService $service;

    protected function setUp(): void
    {
        $this->service = new AvailabilityService();
    }

    protected function hours(): array
    {
        return [
            ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'type' => 'opening_hours'],
            ['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '12:00', 'type' => 'opening_hours'],
        ];
    }

    public function test_generates_slots_for_the_day(): void
    {
        $slots = $this->service->getAvailableSlots('2026-08-31', 60, $this->hours());

        $this->assertCount(3, $slots);
        $this->assertSame('09:00', $slots->first()->start->format('H:i'));
        $this->assertSame('12:00', $slots->last()->end->format('H:i'));
    }

    public function test_excludes_slots_without_an_opening_rule(): void
    {
        $slots = $this->service->getAvailableSlots('2026-08-30', 60, $this->hours()); // Sunday

        $this->assertCount(0, $slots);
    }

    public function test_removes_conflicting_slots(): void
    {
        $slots = $this->service->getAvailableSlots('2026-08-31', 60, $this->hours(), [
            ['start' => '2026-08-31 10:00', 'end' => '2026-08-31 11:00'],
        ]);

        $this->assertCount(2, $slots);
        $this->assertSame('09:00', $slots->first()->start->format('H:i'));
        $this->assertSame('11:00', $slots->last()->start->format('H:i'));
    }

    public function test_respects_buffer_between_bookings(): void
    {
        $slots = $this->service->getAvailableSlots('2026-08-31', 60, $this->hours(), [
            ['start' => '2026-08-31 10:00', 'end' => '2026-08-31 10:30'],
        ], 15);

        $this->assertCount(1, $slots);
        $this->assertSame('11:00', $slots->first()->start->format('H:i'));
    }

    public function test_does_not_generate_slots_partially_outside_the_window(): void
    {
        $slots = $this->service->getAvailableSlots('2026-08-31', 120, $this->hours());

        $this->assertCount(1, $slots);
        $this->assertSame('09:00', $slots->first()->start->format('H:i'));
    }
}