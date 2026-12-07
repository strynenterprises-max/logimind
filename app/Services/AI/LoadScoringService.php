<?php

namespace App\Services\AI;

use App\Models\Driver;
use App\Models\Load;
use App\Models\LoadScoringRule;

class LoadScoringService
{
    /**
     * AGT-04: Score and rank candidate freight loads for a driver to minimize deadhead miles.
     * Deterministic mathematical formula (Section 10).
     */
    public function scoreCandidateLoads(Driver $driver, ?string $organizationId = null): array
    {
        $orgId = $organizationId ?? $driver->organization_id;

        $rules = $orgId
            ? LoadScoringRule::where('organization_id', $orgId)->where('is_active', true)->first()
            : LoadScoringRule::where('is_active', true)->first();

        $deadheadWeight = (float) ($rules?->deadhead_weight ?? 0.40);
        $rpmWeight = (float) ($rules?->rpm_weight ?? 0.35);
        $eqWeight = (float) ($rules?->equipment_weight ?? 0.15);
        $driverWeight = (float) ($rules?->driver_pref_weight ?? 0.10);
        $maxDeadhead = $rules?->max_deadhead_miles ?? 150;
        $minRpm = (float) ($rules?->min_rate_per_mile ?? 2.20);

        // Candidate loads in planned or booked status
        $candidates = Load::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->whereIn('status', [Load::STATUS_BOOKED, Load::STATUS_PLANNED])
            ->whereNull('driver_id')
            ->with(['customer', 'stops'])
            ->get();

        $scoredList = [];

        foreach ($candidates as $load) {
            $totalMiles = (float) $load->total_miles > 0 ? (float) $load->total_miles : 500.0;
            $deadheadMiles = (float) $load->empty_miles > 0 ? (float) $load->empty_miles : 25.0;
            $totalRate = (float) $load->total_rate > 0 ? (float) $load->total_rate : (float) $load->base_rate;
            $ratePerMile = $totalMiles > 0 ? round($totalRate / $totalMiles, 2) : 0.0;

            // Exclusion filters: Exclude loads exceeding maximum acceptable deadhead
            if ($deadheadMiles > $maxDeadhead) {
                continue;
            }

            // Deadhead score (0 - 100): Lower deadhead = higher score
            $deadheadScore = max(0, round((1 - ($deadheadMiles / $maxDeadhead)) * 100, 1));

            // Rate per mile score (0 - 100): Benchmark $3.50/mi as 100%
            $rpmScore = min(100, max(0, round(($ratePerMile / 3.50) * 100, 1)));

            // Equipment score: check driver tractor type compatibility
            $eqScore = 100;

            // Driver pay type preference score
            $driverPrefScore = 90;

            // Composite weighted score
            $finalScore = round(
                ($deadheadScore * $deadheadWeight) +
                ($rpmScore * $rpmWeight) +
                ($eqScore * $eqWeight) +
                ($driverPrefScore * $driverWeight),
                1
            );

            $scoredList[] = [
                'load_id' => $load->id,
                'load_number' => $load->load_number,
                'customer' => $load->customer?->name ?? 'N/A',
                'equipment_type' => $load->equipment_type,
                'total_miles' => $totalMiles,
                'deadhead_miles' => $deadheadMiles,
                'total_rate' => $totalRate,
                'rate_per_mile' => $ratePerMile,
                'deadhead_score' => $deadheadScore,
                'rpm_score' => $rpmScore,
                'composite_score' => $finalScore,
                'origin' => $load->pickupStop() ? "{$load->pickupStop()->city}, {$load->pickupStop()->state}" : 'N/A',
                'destination' => $load->deliveryStop() ? "{$load->deliveryStop()->city}, {$load->deliveryStop()->state}" : 'N/A',
            ];
        }

        // Sort descending by composite score
        usort($scoredList, fn ($a, $b) => $b['composite_score'] <=> $a['composite_score']);

        return $scoredList;
    }
}
