<?php

namespace App\Services\AI\Guardrails;

use App\Models\GuardrailEvent;
use App\Models\Load;
use App\Models\Organization;

class FloorRateGuardrail
{
    /**
     * BR-016: Floor Rate Rule.
     * Evaluates proposed offer rate. Replaces any offer below operating cost plus minimum margin.
     */
    public function evaluateRate(
        float $proposedRate,
        float $miles,
        ?string $organizationId = null,
        ?Load $load = null,
        ?string $sessionId = null
    ): array {
        $costPerMile = $load?->organization?->settings?->cost_per_mile ?? 2.10;
        $minMarginPercent = $load?->organization?->settings?->min_margin_percentage ?? 15.00;

        $operatingCost = $miles * $costPerMile;
        $floorRate = round($operatingCost * (1 + ($minMarginPercent / 100)), 2);

        $isOverridden = false;
        $finalRate = $proposedRate;

        if ($proposedRate < $floorRate) {
            $isOverridden = true;
            $finalRate = $floorRate;

            GuardrailEvent::create([
                'organization_id' => $organizationId ?? $load?->organization_id ?? Organization::first()?->id,
                'ai_session_id' => $sessionId,
                'load_id' => $load?->id,
                'rule_code' => GuardrailEvent::RULE_FLOOR_RATE,
                'action_taken' => 'RATE_OVERRIDDEN',
                'proposed_value' => $proposedRate,
                'enforced_value' => $floorRate,
                'rationale' => "Proposed rate [\${$proposedRate}] is below operating floor [\${$floorRate}] based on {$miles} mi @ \${$costPerMile}/mi + {$minMarginPercent}% margin (BR-016).",
                'metadata' => [
                    'miles' => $miles,
                    'cost_per_mile' => $costPerMile,
                    'min_margin_percent' => $minMarginPercent,
                ],
            ]);
        }

        return [
            'is_overridden' => $isOverridden,
            'original_rate' => $proposedRate,
            'final_rate' => $finalRate,
            'floor_rate' => $floorRate,
            'operating_cost' => round($operatingCost, 2),
        ];
    }
}
