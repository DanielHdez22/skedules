<?php

namespace Crimson\Skedules\Tests\Unit;

use Carbon\Carbon;
use Crimson\Skedules\DataObjects\Request;
use Crimson\Skedules\Enums\DurationMode;
use Crimson\Skedules\Enums\Type;
use Crimson\Skedules\Services\ValidationService;
use PHPUnit\Framework\TestCase;

class ValidationServiceTest extends TestCase
{
    protected ValidationService $service;

    protected function setUp(): void
    {
        $this->service = new ValidationService();
    }

    protected function hours(): array
    {
        return [
            ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'type' => 'opening_hours'],
        ];
    }

    protected function request(
        Type $type = Type::APPOINTMENT,
        DurationMode $mode = DurationMode::TIME_SLOT,
        string $start = '2026-08-31 10:00',
        string $end = '2026-08-31 11:00',
        int $quantity = 1,
    ): Request {
        return new Request(
            type: $type,
            durationMode: $mode,
            start: Carbon::parse($start),
            end: Carbon::parse($end),
            resourceId: 'dr-1',
            customerId: 'c-1',
            quantity: $quantity,
        );
    }

    public function test_valid_request_passes(): void
    {
        $this->assertTrue($this->service->isValid($this->request(), [], $this->hours()));
    }

    public function test_rejects_duration_mode_not_allowed_for_type(): void
    {
        $this->assertFalse($this->service->isValid(
            $this->request(type: Type::APPOINTMENT, mode: DurationMode::HALF_DAY),
            [],
            $this->hours(),
        ));
    }

    public function test_rejects_empty_availability(): void
    {
        $this->assertFalse($this->service->isValid($this->request(), [], []));
    }

    public function test_rejects_inverted_time_range(): void
    {
        $this->assertFalse($this->service->isValid(
            $this->request(start: '2026-08-31 12:00', end: '2026-08-31 10:00'),
            [],
            $this->hours(),
        ));
    }

    public function test_enforces_capacity_bounds(): void
    {
        $rules = ['min_capacity' => 2];
        $request = $this->request(quantity: 1);

        $this->assertFalse($this->service->isValid($request, $rules, $this->hours()));
    }

    public function test_enforces_duration_bounds(): void
    {
        $rules = ['min_duration' => 120];
        $request = $this->request(start: '2026-08-31 10:00', end: '2026-08-31 11:00');

        $this->assertFalse($this->service->isValid($request, $rules, $this->hours()));
        $this->assertNotEmpty($this->service->validate($request, $rules, $this->hours()));
    }
}