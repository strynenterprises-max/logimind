<?php

namespace App\Services;

use App\Models\DriverSettlement;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Load;
use App\Models\SafetyIncident;
use App\Models\Truck;
use App\Models\VehicleInspection;
use App\Models\WorkOrder;
use Carbon\Carbon;

class ExecutiveReportService
{
    /**
     * RPT-01 & SCR-170: Generate comprehensive executive KPI and financial analytics report.
     * When $organizationId is null, aggregates platform-wide across all organizations.
     */
    public function generateExecutiveReport(
        ?string $organizationId = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->subDays(30)->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        // 1. Financial Performance
        $totalBilledRevenue = (float) Invoice::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereNotIn('status', [Invoice::STATUS_VOID])
            ->whereBetween('created_at', [$start, $end])
            ->sum('total_amount');

        $totalCashCollected = (float) InvoicePayment::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereNotIn('status', [InvoicePayment::STATUS_VOID])
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $openArBalance = (float) Invoice::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_VOID])
            ->sum('balance_due');

        $totalPayrollSettlements = (float) DriverSettlement::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereIn('status', [DriverSettlement::STATUS_APPROVED, DriverSettlement::STATUS_PAID])
            ->whereBetween('created_at', [$start, $end])
            ->sum('net_pay');

        $totalMaintenanceExpense = (float) WorkOrder::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->where('status', WorkOrder::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$start, $end])
            ->sum('total_cost');

        $estimatedOperatingProfit = round($totalBilledRevenue - ($totalPayrollSettlements + $totalMaintenanceExpense), 2);
        $netOperatingMarginPct = $totalBilledRevenue > 0
            ? round(($estimatedOperatingProfit / $totalBilledRevenue) * 100, 1)
            : 0.0;

        // 2. Fleet & Deadhead Metrics (Pillar: Reduce deadhead 10% in 6 months)
        $completedLoads = Load::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereNotIn('status', [Load::STATUS_CANCELLED])
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $totalLoadedMiles = (float) $completedLoads->sum('total_miles');
        $totalEmptyMiles = (float) $completedLoads->sum('empty_miles');
        $grandTotalMiles = $totalLoadedMiles + $totalEmptyMiles;

        $deadheadPercent = $grandTotalMiles > 0
            ? round(($totalEmptyMiles / $grandTotalMiles) * 100, 1)
            : 0.0;

        $avgRatePerMile = $totalLoadedMiles > 0
            ? round($totalBilledRevenue / $totalLoadedMiles, 2)
            : 0.0;

        $activeTrucksCount = Truck::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->where('status', 'available')
            ->count();
        $totalTrucksCount = Truck::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->count();
        $fleetUtilizationPct = $totalTrucksCount > 0
            ? round(($activeTrucksCount / $totalTrucksCount) * 100, 1)
            : 0.0;

        // 3. Billing Velocity (Pillar: Delivery to invoice under 24 hours for 80% of loads)
        $invoicedLoads = Load::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereHas('invoices')
            ->whereBetween('created_at', [$start, $end])
            ->with(['statusHistory', 'invoices'])
            ->get();

        $under24HoursCount = 0;
        $totalEvaluatedForBilling = 0;

        foreach ($invoicedLoads as $ld) {
            $deliveredTime = $ld->statusHistory()->where('to_status', Load::STATUS_DELIVERED)->value('created_at');
            $invoiceTime = $ld->invoices()->value('created_at');

            if ($deliveredTime && $invoiceTime) {
                $totalEvaluatedForBilling++;
                $diffHours = Carbon::parse($deliveredTime)->diffInHours(Carbon::parse($invoiceTime));
                if ($diffHours <= 24) {
                    $under24HoursCount++;
                }
            }
        }

        $fastBillingPct = $totalEvaluatedForBilling > 0
            ? round(($under24HoursCount / $totalEvaluatedForBilling) * 100, 1)
            : 100.0; // Default 100% if all auto-generated instantly

        // 4. Safety & Compliance Metrics
        $totalIncidents = SafetyIncident::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereBetween('incident_date', [$start, $end])
            ->count();

        $dotRecordableIncidents = SafetyIncident::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->where('is_dot_recordable', true)
            ->whereBetween('incident_date', [$start, $end])
            ->count();

        $totalDvirs = VehicleInspection::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->whereBetween('inspected_at', [$start, $end])
            ->count();

        $uncorrectedDefects = VehicleInspection::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->where('condition_status', VehicleInspection::CONDITION_DEFECTS_UNCORRECTED)
            ->count();

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'financial' => [
                'total_billed_revenue' => $totalBilledRevenue,
                'total_cash_collected' => $totalCashCollected,
                'open_ar_balance' => $openArBalance,
                'total_driver_payroll' => $totalPayrollSettlements,
                'total_maintenance_expense' => $totalMaintenanceExpense,
                'estimated_operating_profit' => $estimatedOperatingProfit,
                'net_operating_margin_pct' => $netOperatingMarginPct,
            ],
            'fleet_efficiency' => [
                'loads_completed' => $completedLoads->count(),
                'total_loaded_miles' => $totalLoadedMiles,
                'total_empty_miles' => $totalEmptyMiles,
                'deadhead_percentage' => $deadheadPercent,
                'deadhead_reduction_target_met' => $deadheadPercent <= 12.0,
                'avg_rate_per_mile' => $avgRatePerMile,
                'fleet_utilization_pct' => $fleetUtilizationPct,
            ],
            'billing_velocity' => [
                'fast_billing_pct' => $fastBillingPct,
                'target_24h_met' => $fastBillingPct >= 80.0,
                'evaluated_loads' => $totalEvaluatedForBilling,
            ],
            'safety_compliance' => [
                'total_incidents' => $totalIncidents,
                'dot_recordable_incidents' => $dotRecordableIncidents,
                'total_dvir_inspections' => $totalDvirs,
                'open_dvir_defects' => $uncorrectedDefects,
            ],
        ];
    }
}
