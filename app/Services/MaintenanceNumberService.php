<?php

namespace App\Services;

use App\Models\SafetyIncident;
use App\Models\VehicleInspection;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

class MaintenanceNumberService
{
    /**
     * Generate next sequential work order number in format WO-YYYYMM-XXXX.
     */
    public function generateWorkOrderNumber(string $organizationId): string
    {
        $prefix = 'WO-'.date('Ym').'-';

        return DB::transaction(function () use ($organizationId, $prefix) {
            $latest = WorkOrder::withoutTenancy()
                ->where('organization_id', $organizationId)
                ->where('work_order_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('work_order_number')
                ->value('work_order_number');

            if ($latest) {
                $lastSequence = (int) substr($latest, strlen($prefix));
                $nextSequence = $lastSequence + 1;
            } else {
                $nextSequence = 1;
            }

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate next sequential DVIR inspection number in format DVIR-YYYYMM-XXXX.
     */
    public function generateInspectionNumber(string $organizationId): string
    {
        $prefix = 'DVIR-'.date('Ym').'-';

        return DB::transaction(function () use ($organizationId, $prefix) {
            $latest = VehicleInspection::withoutTenancy()
                ->where('organization_id', $organizationId)
                ->where('inspection_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('inspection_number')
                ->value('inspection_number');

            if ($latest) {
                $lastSequence = (int) substr($latest, strlen($prefix));
                $nextSequence = $lastSequence + 1;
            } else {
                $nextSequence = 1;
            }

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate next sequential safety incident number in format SAF-YYYYMM-XXXX.
     */
    public function generateIncidentNumber(string $organizationId): string
    {
        $prefix = 'SAF-'.date('Ym').'-';

        return DB::transaction(function () use ($organizationId, $prefix) {
            $latest = SafetyIncident::withoutTenancy()
                ->where('organization_id', $organizationId)
                ->where('incident_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('incident_number')
                ->value('incident_number');

            if ($latest) {
                $lastSequence = (int) substr($latest, strlen($prefix));
                $nextSequence = $lastSequence + 1;
            } else {
                $nextSequence = 1;
            }

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
