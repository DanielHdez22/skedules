<?php

namespace Crimson\Skedules\Tests\Unit;

use Crimson\Skedules\DataObjects\BookingProposal;
use Crimson\Skedules\DataObjects\CancellationProposal;
use Crimson\Skedules\DataObjects\HoldProposal;
use Crimson\Skedules\DataObjects\Reschedule;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\HoldStatus;
use Crimson\Skedules\Enums\Recurrence;
use Crimson\Skedules\Enums\RuleType;
use Crimson\Skedules\Enums\Status;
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

    public function test_modify_excludes_itself_from_conflicts(): void
    {
        $proposal = (new Skedules())->for('dr-1')
            ->modify('b-1')
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->addPeriod('10:30', '11:30')
            ->withAvailabilityRules($this->hours())
            ->withExistingBookings([
                ['id' => 'b-1', 'start' => '2026-08-31 10:00', 'end' => '2026-08-31 11:00', 'status' => 'confirmed'],
            ])
            ->save();

        $this->assertInstanceOf(BookingProposal::class, $proposal);
        $this->assertEmpty($proposal->conflicts);
        $this->assertTrue($proposal->isValid(), implode('; ', $proposal->errors));
        $this->assertSame('b-1', $proposal->metadata['modified_booking_id']);
        $this->assertInstanceOf(Reschedule::class, $proposal->metadata['reschedule']);
    }

    public function test_modify_still_detects_conflicts_with_other_bookings(): void
    {
        $proposal = (new Skedules())->for('dr-1')
            ->modify('b-1')
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->addPeriod('10:00', '11:00')
            ->withAvailabilityRules($this->hours())
            ->withExistingBookings([
                ['id' => 'b-1', 'start' => '2026-08-31 09:00', 'end' => '2026-08-31 10:00', 'status' => 'confirmed'],
                ['id' => 'b-2', 'start' => '2026-08-31 10:00', 'end' => '2026-08-31 11:00', 'status' => 'confirmed'],
            ])
            ->save();

        $this->assertNotEmpty($proposal->conflicts);
        $this->assertSame('b-2', $proposal->conflicts[0]['id']);
    }

    public function test_recurring_booking_expands_occurrences(): void
    {
        $proposal = (new Skedules())->for('gym-1')
            ->named('Weekly Yoga Class')
            ->booking()
            ->ofType(Type::COURSE)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->weekly([1])
            ->addPeriod('18:00', '19:30')
            ->to('2026-09-21')
            ->withAvailabilityRules($this->hours())
            ->save();

        $this->assertInstanceOf(BookingProposal::class, $proposal);
        $this->assertSame(Recurrence::WEEKLY, $proposal->recurrence);
        $this->assertTrue($proposal->isRecurring());
        $this->assertCount(3, $proposal->occurrences);
        $this->assertSame('2026-08-31 18:00:00', $proposal->occurrences[0]['start']);
        $this->assertSame('2026-09-14 18:00:00', $proposal->occurrences[2]['start']);
    }

    public function test_booking_proposal_carries_default_status(): void
    {
        $proposal = (new Skedules())->for('dr-1')
            ->booking()
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->addPeriod('10:00', '11:00')
            ->withAvailabilityRules($this->hours())
            ->save();

        $this->assertSame(Status::PENDING, $proposal->status);
        $this->assertSame('pending', $proposal->toArray()['status']);
    }

    public function test_hold_proposal_carries_active_status_and_expiry(): void
    {
        $hold = (new Skedules())->for('dr-1')
            ->hold(20)
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate('2026-08-31')
            ->addPeriod('10:00', '11:00')
            ->withAvailabilityRules($this->hours())
            ->save();

        $this->assertSame(HoldStatus::ACTIVE, $hold->status);
        $this->assertFalse($hold->isExpired());
        $this->assertSame('active', $hold->toArray()['status']);
    }

    public function test_blocked_and_overtime_use_rule_type_values(): void
    {
        $blocked = (new Skedules())->for('dr-1')
            ->blocked()
            ->forDate('2026-08-31')
            ->addPeriod('12:00', '13:00')
            ->save();

        $this->assertSame(RuleType::BLOCKED_PERIOD->value, $blocked['type']);

        $overtime = (new Skedules())->for('dr-1')
            ->overtime()
            ->forDate('2026-08-31')
            ->addPeriod('08:00', '09:00')
            ->save();

        $this->assertSame(RuleType::OVERTIME->value, $overtime['type']);
    }

    public function test_config_default_duration_is_respected(): void
    {
        $slots = (new Skedules(['default_duration' => 45]))->for('dr-1')
            ->availability()
            ->forDate('2026-08-31')
            ->withAvailabilityRules($this->hours())
            ->get();

        $this->assertCount(4, $slots);
    }

    public function test_config_advance_booking_days_is_enforced(): void
    {
        $proposal = (new Skedules(['advance_booking_days' => 3]))->for('dr-1')
            ->booking()
            ->ofType(Type::APPOINTMENT)
            ->withDurationMode(DurationMode::TIME_SLOT)
            ->forDate(now()->addDays(40))
            ->addPeriod('10:00', '11:00')
            ->withAvailabilityRules($this->hours())
            ->save();

        $this->assertFalse($proposal->isValid());
        $this->assertStringContainsString('within 3 days in advance', implode(' ', $proposal->errors));
    }

    public function test_config_allow_overlaps_skips_conflict_checks(): void
    {
        $proposal = (new Skedules(['allow_overlaps' => true]))->for('dr-1')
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

        $this->assertEmpty($proposal->conflicts);
        $this->assertEmpty($proposal->availableSlots);
        $this->assertTrue($proposal->isValid());
    }

    public function test_config_cancellation_hours_is_used_as_fallback(): void
    {
        $cancel = (new Skedules(['cancellation_hours' => 48]))->for('dr-1')
            ->cancel('b-1')
            ->forDate(now()->addHours(24))
            ->save();

        $this->assertFalse($cancel->isValid());
        $this->assertStringContainsString('at least 48 hours', implode(' ', $cancel->errors));
    }
}