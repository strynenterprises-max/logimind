<?php

namespace App\Services;

use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\DriverAssignment;
use App\Models\Load;
use App\Models\Trailer;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchAssignmentService
{
    public function __construct(
        protected DispatchConflictEngine $conflictEngine,
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * DSP-01: Assign driver, truck, and trailer to a load.
     * Enforces BR-002 (driver overlap check), BR-003 (safety expiration block), and BR-014.
     *
     * @throws ValidationException
     */
    public function assign(
        Load $load,
        Driver $driver,
        ?Truck $truck = null,
        ?Trailer $trailer = null,
        ?User $dispatcher = null,
        bool $dispatchImmediately = false,
        bool $isTeamDriver = false,
        ?string $safetyOverrideReason = null
    ): Dispatch {
        // Step 1: Run conflict engine checks
        $this->conflictEngine->validateAssignment(
            load: $load,
            driver: $driver,
            truck: $truck,
            trailer: $trailer,
            isTeamDriver: $isTeamDriver,
            safetyOverrideReason: $safetyOverrideReason,
            actor: $dispatcher
        );

        // Step 2: Atomic assignment transaction
        return DB::transaction(function () use (
            $load,
            $driver,
            $truck,
            $trailer,
            $dispatcher,
            $dispatchImmediately,
            $isTeamDriver,
            $safetyOverrideReason
        ) {
            // Cancel any previously active dispatch on this load if it exists
            Dispatch::where('load_id', $load->id)
                ->where('status', Dispatch::STATUS_ACTIVE)
                ->update(['status' => Dispatch::STATUS_CANCELLED]);

            // Create new active Dispatch record
            $hasSafetyOverride = ! empty($safetyOverrideReason);
            $dispatch = Dispatch::create([
                'organization_id' => $load->organization_id,
                'load_id' => $load->id,
                'driver_id' => $driver->id,
                'truck_id' => $truck?->id,
                'trailer_id' => $trailer?->id,
                'dispatcher_id' => $dispatcher?->id,
                'status' => Dispatch::STATUS_ACTIVE,
                'assigned_at' => now(),
                'dispatched_at' => $dispatchImmediately ? now() : null,
                'has_safety_override' => $hasSafetyOverride,
                'safety_override_reason' => $safetyOverrideReason,
                'safety_override_by' => $hasSafetyOverride ? $dispatcher?->id : null,
            ]);

            // Create DriverAssignment record
            DriverAssignment::create([
                'organization_id' => $load->organization_id,
                'dispatch_id' => $dispatch->id,
                'load_id' => $load->id,
                'driver_id' => $driver->id,
                'assignment_role' => $isTeamDriver ? DriverAssignment::ROLE_TEAM_CO : DriverAssignment::ROLE_PRIMARY,
                'assigned_at' => now(),
                'status' => DriverAssignment::STATUS_ACTIVE,
            ]);

            // Update Load asset pointers
            $load->driver_id = $driver->id;
            $load->truck_id = $truck?->id;
            $load->trailer_id = $trailer?->id;
            $load->dispatcher_id = $dispatcher?->id;
            $load->save();

            // Progress load state machine
            if ($load->status === Load::STATUS_BOOKED) {
                $this->stateMachineService->transition($load, Load::STATUS_PLANNED, $dispatcher, 'Planned for asset assignment');
            }

            if ($load->status === Load::STATUS_PLANNED) {
                $this->stateMachineService->transition($load, Load::STATUS_ASSIGNED, $dispatcher, "Assigned to driver {$driver->full_name}");
            }

            if ($dispatchImmediately && $load->status === Load::STATUS_ASSIGNED) {
                $this->stateMachineService->transition($load, Load::STATUS_DISPATCHED, $dispatcher, 'Dispatched to driver');
            }

            // Mark equipment status as assigned
            if ($truck && $truck->status === 'available') {
                $truck->update(['status' => 'assigned']);
            }

            if ($trailer && $trailer->status === 'available') {
                $trailer->update(['status' => 'assigned']);
            }

            // Audit
            $this->auditService->log(
                action: $dispatchImmediately ? 'dispatch.dispatched' : 'dispatch.assigned',
                auditableType: Dispatch::class,
                auditableId: $dispatch->id,
                oldValues: null,
                newValues: [
                    'load_id' => $load->id,
                    'load_number' => $load->load_number,
                    'driver_id' => $driver->id,
                    'driver_name' => $driver->full_name,
                    'truck_unit' => $truck?->unit_number,
                    'trailer_unit' => $trailer?->unit_number,
                    'has_safety_override' => $hasSafetyOverride,
                ],
                flags: ['dispatch_action' => true, 'safety_override' => $hasSafetyOverride],
                organizationId: $load->organization_id
            );

            return $dispatch;
        });
    }

    /**
     * DSP-02: Revert assignment, returning load to Planned status and freeing assets.
     */
    public function revert(Load $load, ?User $dispatcher = null, ?string $reason = 'Dispatch assignment reverted'): Load
    {
        return DB::transaction(function () use ($load, $dispatcher, $reason) {
            $truckId = $load->truck_id;
            $trailerId = $load->trailer_id;
            $driverId = $load->driver_id;

            // Revert state machine: Assigned or Dispatched -> Planned
            if (in_array($load->status, [Load::STATUS_ASSIGNED, Load::STATUS_DISPATCHED], true)) {
                $this->stateMachineService->transition($load, Load::STATUS_PLANNED, $dispatcher, $reason);
            }

            // Deactivate active dispatches and driver assignments
            Dispatch::where('load_id', $load->id)
                ->where('status', Dispatch::STATUS_ACTIVE)
                ->update([
                    'status' => Dispatch::STATUS_REVERTED,
                    'completed_at' => now(),
                ]);

            DriverAssignment::where('load_id', $load->id)
                ->where('status', DriverAssignment::STATUS_ACTIVE)
                ->update([
                    'status' => DriverAssignment::STATUS_CANCELLED,
                    'unassigned_at' => now(),
                ]);

            // Release load pointers
            $load->driver_id = null;
            $load->truck_id = null;
            $load->trailer_id = null;
            $load->save();

            // Release equipment back to available if not assigned to other active loads
            if ($truckId) {
                $otherActiveTruckLoads = Load::where('organization_id', $load->organization_id)
                    ->where('truck_id', $truckId)
                    ->where('id', '!=', $load->id)
                    ->whereIn('status', [Load::STATUS_ASSIGNED, Load::STATUS_DISPATCHED, Load::STATUS_IN_TRANSIT])
                    ->exists();

                if (! $otherActiveTruckLoads) {
                    Truck::where('id', $truckId)->where('status', 'assigned')->update(['status' => 'available']);
                }
            }

            if ($trailerId) {
                $otherActiveTrailerLoads = Load::where('organization_id', $load->organization_id)
                    ->where('trailer_id', $trailerId)
                    ->where('id', '!=', $load->id)
                    ->whereIn('status', [Load::STATUS_ASSIGNED, Load::STATUS_DISPATCHED, Load::STATUS_IN_TRANSIT])
                    ->exists();

                if (! $otherActiveTrailerLoads) {
                    Trailer::where('id', $trailerId)->where('status', 'assigned')->update(['status' => 'available']);
                }
            }

            // Audit
            $this->auditService->log(
                action: 'dispatch.reverted',
                auditableType: Load::class,
                auditableId: $load->id,
                oldValues: ['driver_id' => $driverId, 'truck_id' => $truckId, 'trailer_id' => $trailerId],
                newValues: ['status' => Load::STATUS_PLANNED, 'reason' => $reason],
                flags: ['dispatch_action' => true],
                organizationId: $load->organization_id
            );

            return $load;
        });
    }
}
