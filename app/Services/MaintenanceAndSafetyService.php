<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\InspectionDefect;
use App\Models\MaintenanceSchedule;
use App\Models\SafetyIncident;
use App\Models\Truck;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

class MaintenanceAndSafetyService
{
    public function __construct(
        protected MaintenanceNumberService $numberService,
        protected AuditService $auditService
    ) {}

    /**
     * MNT-01: Create a maintenance work order.
     * Enforces BR-014: If priority is high/critical, marks equipment as in_maintenance.
     */
    public function createWorkOrder(array $data, ?User $creator = null): WorkOrder
    {
        $orgId = $data['organization_id'] ?? auth()->user()?->organization_id;

        return DB::transaction(function () use ($data, $orgId, $creator) {
            $woNumber = $this->numberService->generateWorkOrderNumber($orgId);

            $truck = ! empty($data['truck_id']) ? Truck::find($data['truck_id']) : null;
            $odometer = $data['odometer_at_service'] ?? $truck?->current_odometer;

            $workOrder = WorkOrder::create([
                'organization_id' => $orgId,
                'work_order_number' => $woNumber,
                'truck_id' => $data['truck_id'] ?? null,
                'trailer_id' => $data['trailer_id'] ?? null,
                'status' => $data['status'] ?? WorkOrder::STATUS_OPEN,
                'priority' => $data['priority'] ?? WorkOrder::PRIORITY_MEDIUM,
                'maintenance_type' => $data['maintenance_type'] ?? 'preventative',
                'description' => $data['description'],
                'vendor_or_shop_name' => $data['vendor_or_shop_name'] ?? null,
                'odometer_at_service' => $odometer,
                'scheduled_date' => $data['scheduled_date'] ?? now()->toDateString(),
                'assigned_mechanic_id' => $data['assigned_mechanic_id'] ?? null,
                'created_by' => $creator?->id ?? auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            // Add line items if provided
            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $qty = (float) ($item['quantity'] ?? 1.00);
                    $unitCost = (float) ($item['unit_cost'] ?? 0.00);
                    $total = round($qty * $unitCost, 2);

                    $workOrder->items()->create([
                        'organization_id' => $orgId,
                        'item_type' => $item['item_type'] ?? 'part',
                        'part_number' => $item['part_number'] ?? null,
                        'description' => $item['description'],
                        'quantity' => $qty,
                        'unit_cost' => $unitCost,
                        'total_cost' => $total,
                    ]);
                }

                $workOrder->recalculateCosts();
            }

            // BR-014: If priority is high or critical, update truck/trailer to in_maintenance or out_of_service
            if ($truck && in_array($workOrder->priority, [WorkOrder::PRIORITY_HIGH, WorkOrder::PRIORITY_CRITICAL], true)) {
                $status = $workOrder->priority === WorkOrder::PRIORITY_CRITICAL ? 'out_of_service' : 'in_maintenance';
                $truck->update(['status' => $status]);
            }

            $this->auditService->log(
                action: 'maintenance.work_order_created',
                auditableType: WorkOrder::class,
                auditableId: $workOrder->id,
                oldValues: null,
                newValues: [
                    'work_order_number' => $workOrder->work_order_number,
                    'priority' => $workOrder->priority,
                    'truck_id' => $workOrder->truck_id,
                ],
                flags: ['maintenance_action' => true],
                organizationId: $orgId
            );

            return $workOrder;
        });
    }

    /**
     * MNT-02: Complete a maintenance work order.
     * Updates costs, marks completed, restores truck availability if no other defects exist,
     * updates preventative maintenance schedules, and logs financial transaction.
     */
    public function completeWorkOrder(WorkOrder $workOrder, ?User $completer = null, ?string $notes = null): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $completer, $notes) {
            $workOrder->recalculateCosts();

            $workOrder->update([
                'status' => WorkOrder::STATUS_COMPLETED,
                'completed_at' => now(),
                'completed_by' => $completer?->id ?? auth()->id(),
                'notes' => $notes ?? $workOrder->notes,
            ]);

            // If truck was in_maintenance, check if any other open critical work orders exist
            if ($workOrder->truck_id) {
                $truck = $workOrder->truck;
                if ($truck && in_array($truck->status, ['in_maintenance', 'out_of_service'], true)) {
                    $hasOtherOpenCriticalOrders = WorkOrder::where('organization_id', $workOrder->organization_id)
                        ->where('truck_id', $truck->id)
                        ->where('id', '!=', $workOrder->id)
                        ->whereIn('status', [WorkOrder::STATUS_OPEN, WorkOrder::STATUS_IN_PROGRESS])
                        ->whereIn('priority', [WorkOrder::PRIORITY_HIGH, WorkOrder::PRIORITY_CRITICAL])
                        ->exists();

                    $hasOpenCriticalDefects = InspectionDefect::where('organization_id', $workOrder->organization_id)
                        ->whereHas('inspection', fn ($q) => $q->where('truck_id', $truck->id))
                        ->where('is_corrected', false)
                        ->where('severity', InspectionDefect::SEVERITY_CRITICAL)
                        ->exists();

                    if (! $hasOtherOpenCriticalOrders && ! $hasOpenCriticalDefects) {
                        $truck->update(['status' => 'available']);
                    }
                }

                // Update related maintenance schedules for this truck
                MaintenanceSchedule::where('organization_id', $workOrder->organization_id)
                    ->where('truck_id', $workOrder->truck_id)
                    ->where('is_overdue', true)
                    ->each(function (MaintenanceSchedule $sched) use ($workOrder) {
                        $sched->update([
                            'is_overdue' => false,
                            'last_service_date' => now()->toDateString(),
                            'last_service_odometer' => $workOrder->odometer_at_service,
                            'next_service_date' => $sched->interval_days ? now()->addDays($sched->interval_days)->toDateString() : null,
                            'next_service_odometer' => ($sched->interval_miles && $workOrder->odometer_at_service)
                                ? $workOrder->odometer_at_service + $sched->interval_miles
                                : null,
                        ]);
                    });
            }

            // Financial transaction audit (BR-010)
            if ((float) $workOrder->total_cost > 0) {
                FinancialTransaction::create([
                    'organization_id' => $workOrder->organization_id,
                    'transaction_type' => FinancialTransaction::TYPE_ADJUSTMENT,
                    'reference_type' => 'work_order',
                    'reference_id' => $workOrder->id,
                    'amount' => $workOrder->total_cost,
                    'debit_credit' => 'debit', // Maintenance expense debit
                    'actor_id' => $completer?->id ?? auth()->id(),
                    'metadata' => [
                        'work_order_number' => $workOrder->work_order_number,
                        'truck_id' => $workOrder->truck_id,
                    ],
                ]);
            }

            $this->auditService->log(
                action: 'maintenance.work_order_completed',
                auditableType: WorkOrder::class,
                auditableId: $workOrder->id,
                oldValues: ['status' => WorkOrder::STATUS_OPEN],
                newValues: [
                    'status' => WorkOrder::STATUS_COMPLETED,
                    'total_cost' => $workOrder->total_cost,
                    'completed_by' => $completer?->id ?? auth()->id(),
                ],
                flags: ['maintenance_action' => true, 'financial_action' => true],
                organizationId: $workOrder->organization_id
            );

            return $workOrder;
        });
    }

    /**
     * INS-01: Record a Driver Vehicle Inspection Report (DVIR).
     * Enforces BR-014: Unresolved critical inspection defect automatically flags truck as out_of_service.
     */
    public function recordDvir(array $data, ?User $actor = null): VehicleInspection
    {
        $orgId = $data['organization_id'] ?? auth()->user()?->organization_id;

        return DB::transaction(function () use ($data, $orgId) {
            $inspectionNumber = $this->numberService->generateInspectionNumber($orgId);

            $hasCritical = false;
            $defectsList = $data['defects'] ?? [];

            foreach ($defectsList as $defect) {
                if (($defect['severity'] ?? 'minor') === InspectionDefect::SEVERITY_CRITICAL) {
                    $hasCritical = true;
                    break;
                }
            }

            $conditionStatus = empty($defectsList)
                ? VehicleInspection::CONDITION_SATISFACTORY
                : VehicleInspection::CONDITION_DEFECTS_UNCORRECTED;

            $inspection = VehicleInspection::create([
                'organization_id' => $orgId,
                'inspection_number' => $inspectionNumber,
                'driver_id' => $data['driver_id'],
                'truck_id' => $data['truck_id'] ?? null,
                'trailer_id' => $data['trailer_id'] ?? null,
                'inspection_type' => $data['inspection_type'] ?? VehicleInspection::TYPE_PRE_TRIP,
                'odometer_reading' => $data['odometer_reading'] ?? null,
                'condition_status' => $conditionStatus,
                'has_critical_defects' => $hasCritical,
                'certified_by_driver' => true,
                'remarks' => $data['remarks'] ?? null,
                'location' => $data['location'] ?? null,
                'inspected_at' => $data['inspected_at'] ?? now(),
            ]);

            // Save defects
            foreach ($defectsList as $def) {
                $inspection->defects()->create([
                    'organization_id' => $orgId,
                    'component' => $def['component'],
                    'severity' => $def['severity'] ?? InspectionDefect::SEVERITY_MINOR,
                    'description' => $def['description'],
                    'is_corrected' => false,
                ]);
            }

            // BR-014: If critical defects exist, automatically flag truck out_of_service
            if ($hasCritical && ! empty($data['truck_id'])) {
                Truck::where('id', $data['truck_id'])->update(['status' => 'out_of_service']);
            }

            $this->auditService->log(
                action: 'safety.dvir_recorded',
                auditableType: VehicleInspection::class,
                auditableId: $inspection->id,
                oldValues: null,
                newValues: [
                    'inspection_number' => $inspection->inspection_number,
                    'condition_status' => $inspection->condition_status,
                    'has_critical_defects' => $hasCritical,
                ],
                flags: ['safety_action' => true, 'is_security_alert' => $hasCritical],
                organizationId: $orgId
            );

            return $inspection;
        });
    }

    /**
     * Correct an inspection defect and sign off.
     */
    public function correctDefect(
        InspectionDefect $defect,
        User $mechanic,
        ?string $mechanicSignature,
        ?WorkOrder $workOrder = null
    ): InspectionDefect {
        return DB::transaction(function () use ($defect, $mechanic, $mechanicSignature, $workOrder) {
            $defect->update([
                'is_corrected' => true,
                'corrected_at' => now(),
                'corrected_by' => $mechanic->id,
                'work_order_id' => $workOrder?->id,
            ]);

            $inspection = $defect->inspection;

            // Check if all defects on this DVIR are now corrected
            $remainingUncorrected = $inspection->defects()->where('is_corrected', false)->count();

            if ($remainingUncorrected === 0) {
                $inspection->update([
                    'condition_status' => VehicleInspection::CONDITION_DEFECTS_CORRECTED,
                    'mechanic_signature_name' => $mechanicSignature ?? $mechanic->name,
                    'mechanic_signed_at' => now(),
                ]);

                // Check if truck can be restored to available
                if ($inspection->truck_id) {
                    $truck = $inspection->truck;
                    if ($truck && $truck->status === 'out_of_service') {
                        $otherCriticalOpen = InspectionDefect::where('organization_id', $inspection->organization_id)
                            ->whereHas('inspection', fn ($q) => $q->where('truck_id', $truck->id)->where('id', '!=', $inspection->id))
                            ->where('is_corrected', false)
                            ->where('severity', InspectionDefect::SEVERITY_CRITICAL)
                            ->exists();

                        if (! $otherCriticalOpen) {
                            $truck->update(['status' => 'available']);
                        }
                    }
                }
            }

            $this->auditService->log(
                action: 'safety.defect_corrected',
                auditableType: InspectionDefect::class,
                auditableId: $defect->id,
                oldValues: ['is_corrected' => false],
                newValues: ['is_corrected' => true, 'corrected_by' => $mechanic->id],
                flags: ['safety_action' => true],
                organizationId: $defect->organization_id
            );

            return $defect;
        });
    }

    /**
     * SAF-01: Log safety incident (collision, citation, spill, etc.).
     */
    public function recordIncident(array $data, ?User $reporter = null): SafetyIncident
    {
        $orgId = $data['organization_id'] ?? auth()->user()?->organization_id;

        return DB::transaction(function () use ($data, $orgId, $reporter) {
            $incidentNumber = $this->numberService->generateIncidentNumber($orgId);

            $incident = SafetyIncident::create([
                'organization_id' => $orgId,
                'incident_number' => $incidentNumber,
                'driver_id' => $data['driver_id'] ?? null,
                'truck_id' => $data['truck_id'] ?? null,
                'trailer_id' => $data['trailer_id'] ?? null,
                'load_id' => $data['load_id'] ?? null,
                'incident_type' => $data['incident_type'],
                'severity' => $data['severity'] ?? SafetyIncident::SEVERITY_MEDIUM,
                'status' => SafetyIncident::STATUS_OPEN,
                'incident_date' => $data['incident_date'] ?? now(),
                'location' => $data['location'],
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'police_report_number' => $data['police_report_number'] ?? null,
                'issuing_agency' => $data['issuing_agency'] ?? null,
                'is_preventable' => isset($data['is_preventable']) ? (bool) $data['is_preventable'] : null,
                'is_dot_recordable' => ! empty($data['is_dot_recordable']),
                'description' => $data['description'],
                'action_plan' => $data['action_plan'] ?? null,
                'claim_cost_estimate' => $data['claim_cost_estimate'] ?? 0.00,
                'reported_by' => $reporter?->id ?? auth()->id(),
            ]);

            // If truck sustained equipment damage or collision, mark in_maintenance
            if (! empty($data['truck_id']) && in_array($incident->incident_type, [SafetyIncident::TYPE_COLLISION, SafetyIncident::TYPE_EQUIPMENT_DAMAGE], true)) {
                Truck::where('id', $data['truck_id'])->update(['status' => 'out_of_service']);
            }

            $this->auditService->log(
                action: 'safety.incident_reported',
                auditableType: SafetyIncident::class,
                auditableId: $incident->id,
                oldValues: null,
                newValues: [
                    'incident_number' => $incident->incident_number,
                    'incident_type' => $incident->incident_type,
                    'severity' => $incident->severity,
                ],
                flags: ['safety_action' => true, 'is_security_alert' => true],
                organizationId: $orgId
            );

            return $incident;
        });
    }

    /**
     * BR-014: Check maintenance schedules and flag overdue trucks as unavailable.
     */
    public function checkAndFlagOverdueSchedules(string $organizationId): int
    {
        $today = now()->startOfDay();
        $overdueCount = 0;

        $schedules = MaintenanceSchedule::where('organization_id', $organizationId)
            ->where('status', 'active')
            ->with(['truck', 'trailer'])
            ->get();

        foreach ($schedules as $sched) {
            $isOverdue = false;

            if ($sched->next_service_date && $sched->next_service_date->lt($today)) {
                $isOverdue = true;
            }

            if ($sched->next_service_odometer && $sched->truck && $sched->truck->current_odometer >= $sched->next_service_odometer) {
                $isOverdue = true;
            }

            if ($isOverdue && ! $sched->is_overdue) {
                $sched->update(['is_overdue' => true]);
                $overdueCount++;

                // BR-014: Overdue maintenance flags truck unavailable
                if ($sched->truck && $sched->truck->status === 'available') {
                    $sched->truck->update(['status' => 'in_maintenance']);
                }
            }
        }

        return $overdueCount;
    }
}
