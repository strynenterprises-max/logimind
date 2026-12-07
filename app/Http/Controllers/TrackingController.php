<?php

namespace App\Http\Controllers;

use App\Models\Load;
use App\Services\TrackingAndGeofenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingAndGeofenceService $trackingService
    ) {}

    /**
     * TRC-01: Ingest GPS location ping.
     */
    public function ping(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'load_id' => ['nullable', 'uuid', 'exists:loads,id'],
            'driver_id' => ['nullable', 'uuid', 'exists:drivers,id'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed_mph' => ['nullable', 'numeric', 'min:0'],
            'heading_degrees' => ['nullable', 'numeric', 'between:0,360'],
            'altitude_feet' => ['nullable', 'numeric'],
            'odometer_miles' => ['nullable', 'integer', 'min:0'],
            'battery_level_percent' => ['nullable', 'integer', 'between:0,100'],
            'source' => ['nullable', 'string', 'in:driver_app,eld_webhook,manual_ping'],
            'address_reverse_geo' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->trackingService->recordPing($validated, auth()->user());

        return response()->json([
            'message' => 'Location ping recorded successfully.',
            'event_id' => $result['tracking_event']->id,
            'recorded_at' => $result['tracking_event']->recorded_at->toIso8601String(),
            'geofence' => $result['geofence_triggered'],
            'eta' => $result['eta'],
        ], 201);
    }

    /**
     * TRC-02: Get historical breadcrumbs for a load.
     */
    public function breadcrumbs(Request $request, Load $load): JsonResponse
    {
        $this->authorizeTenantAccess($load);

        $limit = min((int) $request->input('limit', 100), 500);
        $breadcrumbs = $this->trackingService->getBreadcrumbs($load, $limit);

        return response()->json([
            'load_id' => $load->id,
            'load_number' => $load->load_number,
            'status' => $load->status,
            'count' => $breadcrumbs->count(),
            'breadcrumbs' => $breadcrumbs->map(fn ($pt) => [
                'latitude' => (float) $pt->latitude,
                'longitude' => (float) $pt->longitude,
                'speed_mph' => (float) $pt->speed_mph,
                'heading' => (float) $pt->heading_degrees,
                'recorded_at' => $pt->recorded_at->toIso8601String(),
                'address' => $pt->address_reverse_geo,
            ]),
        ]);
    }

    protected function authorizeTenantAccess(Load $load): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $load->organization_id !== $tenantId) {
            abort(404, 'Load not found.');
        }
    }
}
