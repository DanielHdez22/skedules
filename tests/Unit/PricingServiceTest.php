<?php

namespace Crimson\Skedules\Tests\Unit;

use Crimson\Skedules\Services\PricingService;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    protected PricingService $service;

    protected function setUp(): void
    {
        $this->service = new PricingService();
    }

    public function test_base_price_times_quantity(): void
    {
        $result = $this->service->calculate(500, 2);

        $this->assertSame(1000, $result['total']);
        $this->assertSame(2, $result['quantity']);
    }

    public function test_applies_flat_modifier(): void
    {
        $result = $this->service->calculate(100, 1, 60, [
            ['modifier_type' => 'flat', 'value' => 50, 'priority' => 1],
        ]);

        $this->assertSame(150, $result['total']);
    }

    public function test_applies_percentage_modifier(): void
    {
        $result = $this->service->calculate(200, 1, 60, [
            ['modifier_type' => 'percentage', 'value' => 10, 'priority' => 1],
        ]);

        $this->assertSame(220, $result['total']);
    }

    public function test_applies_fixed_override_per_quantity(): void
    {
        $result = $this->service->calculate(100, 3, 60, [
            ['modifier_type' => 'fixed_override', 'value' => 400, 'priority' => 1],
        ]);

        $this->assertSame(1200, $result['total']);
    }

    public function test_applies_higher_priority_first(): void
    {
        $result = $this->service->calculate(100, 2, 60, [
            ['modifier_type' => 'flat', 'value' => 50, 'priority' => 1],
            ['modifier_type' => 'percentage', 'value' => 10, 'priority' => 2],
        ]);

        $this->assertSame(270, $result['total']);
    }

    public function test_only_applies_rules_matching_context(): void
    {
        $rules = [
            ['modifier_type' => 'percentage', 'value' => 10, 'priority' => 2, 'conditions' => ['member' => 'gold']],
        ];

        $withoutCondition = $this->service->calculate(100, 1, 60, $rules, ['member' => 'silver']);
        $withCondition = $this->service->calculate(100, 1, 60, $rules, ['member' => 'gold']);

        $this->assertSame(100, $withoutCondition['total']);
        $this->assertSame(110, $withCondition['total']);
    }
}