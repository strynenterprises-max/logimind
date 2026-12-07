<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\ExecutiveReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExecutiveReportController extends Controller
{
    public function __construct(
        protected ExecutiveReportService $reportService
    ) {}

    /**
     * RPT-01 & SCR-170: Executive Analytics & Fleet KPI Dashboard.
     */
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);

        // Resolve Organization Scope:
        // SuperAdmin can filter by specific organization_id or leave null for platform-wide.
        // Tenant user is always constrained to their assigned organization.
        $orgId = $isSuperAdmin
            ? ($request->filled('organization_id') ? $request->input('organization_id') : null)
            : $user?->organization_id;

        // Resolve Date Range (Supports presets or explicit dates)
        $preset = $request->input('preset', '30d');
        [$startDate, $endDate] = $this->resolveDateRange($request, $preset);

        $report = $this->reportService->generateExecutiveReport($orgId, $startDate, $endDate);

        if ($request->input('export') === 'csv') {
            return $this->exportCsv($report, $orgId);
        }

        if ($request->wantsJson()) {
            return response()->json($report);
        }

        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name', 'slug', 'dot_number'])
            : collect();

        $selectedOrganization = $orgId ? Organization::find($orgId) : null;

        return view('reports.executive', compact(
            'report',
            'startDate',
            'endDate',
            'preset',
            'isSuperAdmin',
            'organizations',
            'selectedOrganization',
            'orgId'
        ));
    }

    /**
     * RPT-01: Financial Summary JSON API endpoint.
     */
    public function financialSummary(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);

        $orgId = $isSuperAdmin
            ? ($request->filled('organization_id') ? $request->input('organization_id') : null)
            : $user?->organization_id;

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $report = $this->reportService->generateExecutiveReport($orgId, $startDate, $endDate);

        return response()->json($report);
    }

    /**
     * Resolve start and end dates based on preset or explicit input.
     *
     * @return array{0: string, 1: string}
     */
    protected function resolveDateRange(Request $request, string $preset): array
    {
        if ($request->filled('start_date') && $request->filled('end_date')) {
            return [
                $request->input('start_date'),
                $request->input('end_date'),
            ];
        }

        return match ($preset) {
            '7d' => [now()->subDays(7)->toDateString(), now()->toDateString()],
            'mtd' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            'qtd' => [now()->firstOfQuarter()->toDateString(), now()->toDateString()],
            'ytd' => [now()->startOfYear()->toDateString(), now()->toDateString()],
            default => [now()->subDays(30)->toDateString(), now()->toDateString()],
        };
    }

    /**
     * Stream CSV export of executive analytics.
     */
    protected function exportCsv(array $report, ?string $orgId = null): StreamedResponse
    {
        $orgName = $orgId ? (Organization::find($orgId)?->name ?? 'Carrier_'.$orgId) : 'Platform_Wide';
        $fileName = 'logimind_executive_kpi_'.str_replace(' ', '_', $orgName).'_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($report, $orgName) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['LOGIMIND AI-TMS EXECUTIVE KPI & FINANCIAL REPORT']);
            fputcsv($handle, ['Scope', $orgName]);
            fputcsv($handle, ['Period', $report['period']['start_date'].' to '.$report['period']['end_date']]);
            fputcsv($handle, ['Exported At', now()->toIso8601String()]);
            fputcsv($handle, []);

            fputcsv($handle, ['FINANCIAL METRICS', 'VALUE (USD)']);
            fputcsv($handle, ['Total Billed Revenue', '$'.number_format($report['financial']['total_billed_revenue'], 2)]);
            fputcsv($handle, ['Total Cash Collected', '$'.number_format($report['financial']['total_cash_collected'], 2)]);
            fputcsv($handle, ['Outstanding A/R Balance', '$'.number_format($report['financial']['open_ar_balance'], 2)]);
            fputcsv($handle, ['Total Driver Settlements', '$'.number_format($report['financial']['total_driver_payroll'], 2)]);
            fputcsv($handle, ['Total Maintenance Expense', '$'.number_format($report['financial']['total_maintenance_expense'], 2)]);
            fputcsv($handle, ['Estimated Operating Profit', '$'.number_format($report['financial']['estimated_operating_profit'], 2)]);
            fputcsv($handle, ['Net Operating Margin %', $report['financial']['net_operating_margin_pct'].'%']);
            fputcsv($handle, []);

            fputcsv($handle, ['FLEET EFFICIENCY & DEADHEAD', 'VALUE']);
            fputcsv($handle, ['Loads Completed', $report['fleet_efficiency']['loads_completed']]);
            fputcsv($handle, ['Loaded Miles', number_format($report['fleet_efficiency']['total_loaded_miles'])]);
            fputcsv($handle, ['Empty (Deadhead) Miles', number_format($report['fleet_efficiency']['total_empty_miles'])]);
            fputcsv($handle, ['Deadhead Percentage', $report['fleet_efficiency']['deadhead_percentage'].'%']);
            fputcsv($handle, ['Target Met (<= 12%)', $report['fleet_efficiency']['deadhead_reduction_target_met'] ? 'YES' : 'NO']);
            fputcsv($handle, ['Average Rate / Mile', '$'.number_format($report['fleet_efficiency']['avg_rate_per_mile'], 2)]);
            fputcsv($handle, ['Fleet Utilization %', $report['fleet_efficiency']['fleet_utilization_pct'].'%']);
            fputcsv($handle, []);

            fputcsv($handle, ['BILLING VELOCITY', 'VALUE']);
            fputcsv($handle, ['Delivery-to-Invoice < 24h %', $report['billing_velocity']['fast_billing_pct'].'%']);
            fputcsv($handle, ['Target (>= 80%) Met', $report['billing_velocity']['target_24h_met'] ? 'YES' : 'NO']);
            fputcsv($handle, ['Evaluated Loads', $report['billing_velocity']['evaluated_loads']]);
            fputcsv($handle, []);

            fputcsv($handle, ['SAFETY & COMPLIANCE', 'VALUE']);
            fputcsv($handle, ['Total Safety Incidents', $report['safety_compliance']['total_incidents']]);
            fputcsv($handle, ['DOT Recordable Collisions', $report['safety_compliance']['dot_recordable_incidents']]);
            fputcsv($handle, ['DVIR Inspections Logged', $report['safety_compliance']['total_dvir_inspections']]);
            fputcsv($handle, ['Open Uncorrected Defects', $report['safety_compliance']['open_dvir_defects']]);

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }
}
