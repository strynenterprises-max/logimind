<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Load;
use App\Models\Trailer;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DispatchConflictEngine
{
    /**
     * Active load statuses that indicate the driver is currently engaged on a load.
     *
     * @var array<string>
     */
    protected array $activeLoadStatuses = [
        Load::STATUS_ASSIGNED,
        Load::STATUS_DISPATCHED,
        Load::STATUS_EN_ROUTE_TO_PICKUP,
        Load::STATUS_AT_PICKUP,
        Load::STATUS_LOADED,
        Load::STATUS_IN_TRANSIT,
        Load::STATUS_AT_DELIVERY,
    ];

    /**
     * Validate whether a driver, truck, and trailer can be assigned to a load.
     * Enforces BR-002, BR-003, and BR-014.
     *
     * @throws ValidationException (with status 409 for conflicts, 422 for safety)
     */
    public function validateAssignment(
        Load $load,
        Driver $driver,
        ?Truck $truck = null,
        ?Trailer $trailer = null,
        bool $isTeamDriver = false,
        ?string $safetyOverrideReason = null,
        ?User $actor = null
    ): void {
        // BR-002: No overlapping active loads per driver (team drivers excepted)
        $this->checkDriverOverlap($driver, $load, $isTeamDriver);

        // BR-003: Expired CDL or medical card blocks dispatch (override with reason)
        $this->checkDriverSafetyCompliance($driver, $safetyOverrideReason, $actor);

        // BR-014: Overdue maintenance or out-of-service flags truck unavailable
        if ($truck) {
            $this->checkTruckAvailability($truck, $load);
        }

        if ($trailer) {
            $this->checkTrailerAvailability($trailer, $load);
        }
    }

    /**
     * BR-002: Check for overlapping active load assignments for the driver.
     *
     * @throws ValidationException
     */
    protected function checkDriverOverlap(Driver $driver, Load $targetLoad, bool $isTeamDriver): void
    {
        if ($isTeamDriver) {
            return;
        }

        $conflictingLoad = Load::where('organization_id', $targetLoad->organization_id)
            ->where('driver_id', $driver->id)
            ->where('id', '!=', $targetLoad->id)
            ->whereIn('status', $this->activeLoadStatuses)
            ->first();

        if ($conflictingLoad) {
            throw ValidationException::withMessages([
                'driver_id' => [
                    "Driver [{$driver->full_name}] is already engaged on active load [{$conflictingLoad->load_number}] in status [{$conflictingLoad->status}]. (BR-002 Conflict)",
                ],
            ])->status(409);
        }
    }

    /**
     * BR-003: Check if driver's CDL or Medical card is expired.
     *
     * @throws ValidationException
     */
    protected function checkDriverSafetyCompliance(
        Driver $driver,
        ?string $safetyOverrideReason,
        ?User $actor
    ): void {
        $today = now()->startOfDay();
        $violations = [];

        if ($driver->cdl_expiration_date && $driver->cdl_expiration_date->lt($today)) {
            $violations[] = "CDL expired on {$driver->cdl_expiration_date->format('Y-m-d')}";
        }

        if ($driver->medical_card_expiration_date && $driver->medical_card_expiration_date->lt($today)) {
            $violations[] = "Medical card expired on {$driver->medical_card_expiration_date->format('Y-m-d')}";
        }

        if (! empty($violations)) {
            $hasOverridePermission = $actor && $actor->hasPermission('dispatch.safety.override');

            if (empty($safetyOverrideReason) || ! $hasOverridePermission) {
                $reasonMsg = empty($safetyOverrideReason)
                    ? 'A supervisor safety override justification is required.'
                    : 'Actor lacks dispatch.safety.override permission.';

                throw ValidationException::withMessages([
                    'driver_id' => [
                        "Safety compliance block for [{$driver->full_name}]: ".implode(', ', $violations).". {$reasonMsg} (BR-003)",
                    ],
                ])->status(409);
            }
        }
    }

    /**
     * BR-014: Ensure truck is in service and not in maintenance.
     *
     * @throws ValidationException
     */
    protected function checkTruckAvailability(Truck $truck, Load $targetLoad): void
    {
        if (in_array($truck->status, ['out_of_service', 'in_maintenance', 'retired'], true)) {
            throw ValidationException::withMessages([
                'truck_id' => [
                    "Truck Unit [{$truck->unit_number}] is currently marked [{$truck->status}] and cannot be assigned. (BR-014)",
                ],
            ])->status(409);
        }

        // Check if truck is already assigned to another active load
        $conflictingLoad = Load::where('organization_id', $targetLoad->organization_id)
            ->where('truck_id', $truck->id)
            ->where('id', '!=', $targetLoad->id)
            ->whereIn('status', $this->activeLoadStatuses)
            ->first();

        if ($conflictingLoad) {
            throw ValidationException::withMessages([
                'truck_id' => [
                    "Truck Unit [{$truck->unit_number}] is already assigned to active load [{$conflictingLoad->load_number}].",
                ],
            ])->status(409);
        }
    }

    /**
     * Ensure trailer is available and not in maintenance.
     *
     * @throws ValidationException
     */
    protected function checkTrailerAvailability(Trailer $trailer, Load $targetLoad): void
    {
        if (in_array($trailer->status, ['out_of_service', 'in_maintenance', 'retired'], true)) {
            throw ValidationException::withMessages([
                'trailer_id' => [
                    "Trailer Unit [{$trailer->unit_number}] is currently marked [{$trailer->status}] and cannot be assigned.",
                ],
            ])->status(409);
        }

        // Check if trailer is assigned to another active load
        $conflictingLoad = Load::where('organization_id', $targetLoad->organization_id)
            ->where('trailer_id', $trailer->id)
            ->where('id', '!=', $targetLoad->id)
            ->whereIn('status', $this->activeLoadStatuses)
            ->first();

        if ($conflictingLoad) {
            throw ValidationException::withMessages([
                'trailer_id' => [
                    "Trailer Unit [{$trailer->unit_number}] is already assigned to active load [{$conflictingLoad->load_number}].",
                ],
            ])->status(409);
        }
    }
}
