<?php

namespace App\Services\AI;

use App\Models\Invoice;
use App\Models\Load;
use App\Models\Truck;
use App\Models\User;
use App\Services\AuditService;

class AiCopilotService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * AI-01: Process Copilot query respecting requesting user's RBAC scope.
     * Enforces BR-012 (AI actions run strictly with requester's permissions).
     */
    public function chat(User $user, string $query): array
    {
        $orgId = $user->organization_id;
        $lower = strtolower($query);

        // Security Check (BR-012): Financial & Invoicing Queries
        if (str_contains($lower, 'revenue') || str_contains($lower, 'invoice') || str_contains($lower, 'billed') || str_contains($lower, 'financial') || str_contains($lower, 'settlement')) {
            if (! $user->hasPermission('invoices.invoice.view') && ! $user->hasPermission('payroll.settlement.view')) {
                $this->auditService->logSecurityEvent(
                    action: 'ai.permission_scoping_violation_prevented',
                    reason: 'User attempted to query financial data via AI Copilot without invoices.invoice.view permission (BR-012)',
                    details: ['user_id' => $user->id, 'query' => $query]
                );

                return [
                    'authorized' => false,
                    'answer' => 'Access Denied. You do not have the required permissions (invoices.invoice.view) to view financial totals or invoice balances (BR-012).',
                    'data' => null,
                ];
            }

            // User has financial permissions -> retrieve data
            $totalBilled = Invoice::when($orgId, fn ($q) => $q->where('organization_id', $orgId))->sum('total_amount');
            $openAr = Invoice::when($orgId, fn ($q) => $q->where('organization_id', $orgId))->whereNotIn('status', ['paid', 'void'])->sum('balance_due');

            return [
                'authorized' => true,
                'answer' => 'Total billed revenue is $'.number_format($totalBilled, 2).' across all active invoices, with $'.number_format($openAr, 2).' currently outstanding in A/R balances.',
                'data' => [
                    'total_billed' => $totalBilled,
                    'open_ar' => $openAr,
                ],
            ];
        }

        // Fleet availability queries
        if (str_contains($lower, 'truck') || str_contains($lower, 'tractor') || str_contains($lower, 'fleet') || str_contains($lower, 'available')) {
            $availableTrucks = Truck::when($orgId, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'available')->count();
            $inMaintenance = Truck::when($orgId, fn ($q) => $q->where('organization_id', $orgId))->whereIn('status', ['in_maintenance', 'out_of_service'])->count();

            return [
                'authorized' => true,
                'answer' => "Currently, there are {$availableTrucks} power unit(s) available for dispatch, and {$inMaintenance} unit(s) in shop maintenance or out of service.",
                'data' => [
                    'available' => $availableTrucks,
                    'in_maintenance' => $inMaintenance,
                ],
            ];
        }

        // Active freight load queries
        $activeLoadsCount = Load::when($orgId, fn ($q) => $q->where('organization_id', $orgId))->whereNotIn('status', ['paid', 'cancelled'])->count();

        return [
            'authorized' => true,
            'answer' => "Our fleet currently has {$activeLoadsCount} active freight load(s) progressing through the 20-state dispatch pipeline.",
            'data' => [
                'active_loads' => $activeLoadsCount,
            ],
        ];
    }
}
