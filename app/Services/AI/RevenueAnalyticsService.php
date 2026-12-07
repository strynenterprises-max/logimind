<?php

namespace App\Services\AI;

use App\Models\Load;

class RevenueAnalyticsService
{
    /**
     * AGT-05: Analyze freight revenue, operating costs, and margins.
     * Rule-based deterministic calculations (no generative estimates).
     */
    public function analyzeMargins(?string $organizationId = null): array
    {
        $activeLoads = Load::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereNotIn('status', [Load::STATUS_CANCELLED])
            ->get();

        $costPerMileDefault = 2.10;
        $totalRevenue = 0.0;
        $totalEstimatedCost = 0.0;
        $loadsBelowMargin = [];
        $missingCostLoads = [];

        foreach ($activeLoads as $load) {
            $revenue = (float) $load->total_rate;
            $miles = (float) $load->total_miles;
            $totalRevenue += $revenue;

            if ($miles <= 0) {
                $missingCostLoads[] = [
                    'load_id' => $load->id,
                    'load_number' => $load->load_number,
                    'issue' => 'Missing total miles or routing distance',
                ];

                continue;
            }

            $operatingCost = $miles * $costPerMileDefault;
            $totalEstimatedCost += $operatingCost;

            $netMargin = $revenue - $operatingCost;
            $marginPercent = $revenue > 0 ? round(($netMargin / $revenue) * 100, 1) : 0.0;

            if ($marginPercent < 15.0) {
                $loadsBelowMargin[] = [
                    'load_id' => $load->id,
                    'load_number' => $load->load_number,
                    'revenue' => $revenue,
                    'estimated_cost' => $operatingCost,
                    'net_margin' => $netMargin,
                    'margin_percent' => $marginPercent,
                ];
            }
        }

        $systemNetMargin = $totalRevenue - $totalEstimatedCost;
        $systemMarginPercent = $totalRevenue > 0 ? round(($systemNetMargin / $totalRevenue) * 100, 1) : 0.0;

        return [
            'total_revenue' => round($totalRevenue, 2),
            'total_operating_cost' => round($totalEstimatedCost, 2),
            'system_net_margin' => round($systemNetMargin, 2),
            'system_margin_percent' => $systemMarginPercent,
            'loads_analyzed' => $activeLoads->count(),
            'sub_margin_loads' => $loadsBelowMargin,
            'missing_cost_loads' => $missingCostLoads,
        ];
    }
}
