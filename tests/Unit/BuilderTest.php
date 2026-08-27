<?php

namespace Crimson\Skedules\Tests\Unit;

use Crimson\Skedules\DataObjects\BookingProposal;
use Crimson\Skedules\DataObjects\CancellationProposal;
use Crimson\Skedules\DataObjects\HoldProposal;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;
use Crimson\Skedules\Skedules;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class BuilderTest extends TestCase
{
    protected function hours(): array
    {
        return [
            ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'type' => 'opening_hours'],
        ];
    }

    public function test_availability_returns_slots(): void
    {
        $slots = (new Skedules())->for('dr-1')
            ->availability()
            ->forDate('2026-08-31')
            ->duration(60)
            ->withAvailabilityRules($this->hours())
            ->get();

        $this->assertInstanceOf(Collection::class, $slots);
        $this->assertCount(3, $slots);
    }

    public function test_booking_returns_a_valid_proposal(): void
    {
        $proposal = (new Skedules())->for('dr-1')
            ->named('Office Hours')
            ->booking()
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->addPeriod('10:00', '11:00')
            ->withAvailabilityRules($this->hours())
            ->withExistingBookings([])
            ->withBasePrice(500, 'MXN')
            ->forCustomer('c-1')
            ->save();

        $this->assertInstanceOf(BookingProposal::class, $proposal);
        $this->assertTrue($proposal->isValid(), implode('; ', $proposal->errors));
        $this->assertSame('2026-08-31 10:00:00', $proposal->start->toDateTimeString());
        $this->assertSame(500, $proposal->pricing['total']);
    }

    public function test_booking_rejects_when_slot_is_taken(): void
    {
        $proposal = (new Skedules())->for('dr-1')
            ->booking()
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->addPeriod('10:00', '11:00')
            ->withAvailabilityRules($this->hours())
            ->withExistingBookings([
                ['start' => '2026-08-31 10:00', 'end' => '2026-08-31 11:00'],
            ])
            ->save();

        $this->assertInstanceOf(BookingProposal::class, $proposal);
        $this->assertNotEmpty($proposal->conflicts);
    }

    public function test_hold_returns_a_valid_proposal(): void
    {
        $hold = (new Skedules())->for('dr-1')
            ->hold(20)
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->addPeriod('10:00', '11:00')
            ->withAvailabilityRules($this->hours())
            ->save();

        $this->assertInstanceOf(HoldProposal::class, $hold);
        $this->assertTrue($hold->isValid());
        $this->assertEqualsWithDelta(20, now()->diffInMinutes($hold->expiresAt), 1);
    }

    public function test_cancellation_is_rejected_within_policy_window(): void
    {
        $cancel = (new Skedules())->for('dr-1')
            ->cancel('b-1')
            ->cancellationPolicy(24)
            ->forDate(now()->addHours(2))
            ->save();

        $this->assertInstanceOf(CancellationProposal::class, $cancel);
        $this->assertFalse($cancel->isValid());
        $this->assertNotEmpty($cancel->errors);
    }

    public function test_cancellation_is_allowed_outside_policy_window(): void
    {
        $cancel = (new Skedules())->for('dr-1')
            ->cancel('b-1')
            ->cancellationPolicy(24)
            ->forDate(now()->addDays(3))
            ->save();

        $this->assertInstanceOf(CancellationProposal::class, $cancel);
        $this->assertTrue($cancel->isValid());
    }
}