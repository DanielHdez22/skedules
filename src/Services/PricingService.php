<?php

namespace Crimson\Skedules\Services;

use Crimson\Skedules\Enums\ModifierType;

class PricingService
{
    public function calculate(
        int $baseAmount,
        int $quantity = 1,
        ?int $durationInMinutes = null,
        array $pricingRules = [],
        array $context = [],
    ): array {
        $amount = $baseAmount * $quantity;

        if (($context['price_per_hour'] ?? false) && $durationInMinutes) {
            $amount = $baseAmount * max(1, (int) ceil($durationInMinutes / 60));
        }

        $applied = [];

        usort($pricingRules, fn (array $a, array $b) => ($b['priority'] ?? 0) <=> ($a['priority'] ?? 0));

        foreach ($pricingRules as $rule) {
            if (!$this->matchesContext($rule, $context)) {
                continue;
            }

            $modifier = ModifierType::tryFrom($rule['modifier_type'] ?? '');

            if (!$modifier) {
                continue;
            }

            $value = $rule['value'] ?? 0;

            $amount = match ($modifier) {
                ModifierType::FLAT => $amount + $value,
                ModifierType::PERCENTAGE => (int) round($amount * (1 + ($value / 100))),
                ModifierType::FIXED_OVERRIDE => $value * $quantity,
            };

            $applied[] = [
                'modifier_type' => $modifier->value,
                'value' => $value,
                'result' => $amount,
            ];
        }

        return [
            'base' => $baseAmount * $quantity,
            'quantity' => $quantity,
            'total' => max(0, $amount),
            'applied' => $applied,
        ];
    }

    public function calculateTotal(
        int $baseAmount,
        int $quantity = 1,
        array $pricingRules = [],
        array $context = [],
    ): int {
        return $this->calculate($baseAmount, $quantity, null, $pricingRules, $context)['total'];
    }

    protected function matchesContext(array $rule, array $context): bool
    {
        if (empty($rule['conditions'])) {
            return true;
        }

        foreach ($rule['conditions'] as $key => $expected) {
            if (!array_key_exists($key, $context)) {
                return false;
            }

            if (is_array($expected)) {
                if (!in_array($context[$key], $expected)) {
                    return false;
                }
            } elseif ($context[$key] != $expected) {
                return false;
            }
        }

        return true;
    }
}