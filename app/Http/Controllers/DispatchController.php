<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Load;
use App\Models\Trailer;
use App\Models\Truck;
use App\Services\DispatchAssignmentService;
use App\Services\TrackingAndGeofenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DispatchController extends Controller
{
    public function __construct(
        protected DispatchAssignmentService $assignmentService,
        protected TrackingAndGeofenceService $trackingService
    ) {}

    /**
     * SCR-050: Live Dispatch Board.
     */
    public function index(Request $request): View|JsonResponse
    {
        // Group loads by dispatch board columns
        $plannedLoads = Load::with(['customer', 'stops'])
            ->whereIn('status', [Load::STATUS_BOOKED, Load::STATUS_PLANNED])
            ->latest()
            ->get();

        $assignedLoads = Load::with(['customer', 'driver', 'truck', 'trailer', 'stops'])
            ->where('status', Load::STATUS_ASSIGNED)
            ->latest()
            ->get();

        $dispatchedLoads = Load::with(['customer', 'driver', 'truck', 'trailer', 'stops', 'trackingEvents' => fn ($q) => $q->latest()->take(1)])
            ->whereIn('status', [
                Load::STATUS_DISPATCHED,
                Load::STATUS_EN_ROUTE_TO_PICKUP,
                Load::STATUS_AT_PICKUP,
                Load::STATUS_LOADED,
                Load::STATUS_IN_TRANSIT,
                Load::STATUS_AT_DELIVERY,
            ])
            ->latest()
            ->get();

        $exceptionLoads = Load::with(['customer', 'driver', 'transitExceptions' => fn ($q) => $q->where('status', 'open')])
            ->where('status', Load::STATUS_EXCEPTION)
            ->orWhereHas('transitExceptions', fn ($q) => $q->where('status', 'open'))
            ->latest()
            ->take(10)
            ->get();

        // Available resources for assignment
        $availableDrivers = Driver::where('status', 'active')->orderBy('first_name')->get();
        $availableTrucks = Truck::where('status', 'available')->orderBy('unit_number')->get();
        $availableTrailers = Trailer::where('status', 'available')->orderBy('unit_number')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'planned' => $plannedLoads,
                'assigned' => $assignedLoads,
                'dispatched' => $dispatchedLoads,
                'exceptions' => $exceptionLoads,
                'available_drivers' => $availableDrivers,
                'available_trucks' => $availableTrucks,
                'available_trailers' => $availableTrailers,
            ]);
        }

        return view('dispatch.board', compact(
            'plannedLoads',
            'assignedLoads',
            'dispatchedLoads',
            'exceptionLoads',
            'availableDrivers',
            'availableTrucks',
            'availableTrailers'
        ));
    }

    /**
     * DSP-01 & SCR-051: Assign driver, truck, and trailer to a load.
     * Enforces BR-002, BR-003, and BR-014.
     */
    public function assign(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'load_id' => ['required', 'uuid', 'exists:loads,id'],
            'driver_id' => ['required', 'uuid', 'exists:drivers,id'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'trailer_id' => ['nullable', 'uuid', 'exists:trailers,id'],
            'dispatch_immediately' => ['boolean'],
            'is_team_driver' => ['boolean'],
            'safety_override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $load = Load::findOrFail($validated['load_id']);
        $this->authorizeTenantAccess($load);

        $driver = Driver::findOrFail($validated['driver_id']);
        $this->authorizeTenantAccess($driver);

        $truck = ! empty($validated['truck_id']) ? Truck::findOrFail($validated['truck_id']) : null;
        if ($truck) {
            $this->authorizeTenantAccess($truck);
        }

        $trailer = ! empty($validated['trailer_id']) ? Trailer::findOrFail($validated['trailer_id']) : null;
        if ($trailer) {
            $this->authorizeTenantAccess($trailer);
        }

        try {
            $dispatch = $this->assignmentService->assign(
                load: $load,
                driver: $driver,
                truck: $truck,
                trailer: $trailer,
                dispatcher: auth()->user(),
                dispatchImmediately: $request->boolean('dispatch_immediately'),
                isTeamDriver: $request->boolean('is_team_driver'),
                safetyOverrideReason: $validated['safety_override_reason'] ?? null
            );
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], $e->status);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Driver and equipment assigned successfully.',
                'dispatch' => $dispatch,
                'load' => $load->fresh(['driver', 'truck', 'trailer']),
            ], 200);
        }

        return redirect()->route('dispatch.board')->with('success', "Load {$load->load_number} assigned to driver {$driver->full_name}.");
    }

    /**
     * DSP-02: Revert assignment, returning load to Planned status and freeing assets.
     */
    public function revert(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($load);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $revertedLoad = $this->assignmentService->revert(
                load: $load,
                dispatcher: auth()->user(),
                reason: $validated['reason'] ?? 'Assignment reverted by dispatcher'
            );
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Assignment for load {$load->load_number} reverted to Planned.",
                'load' => $revertedLoad,
            ]);
        }

        return redirect()->route('dispatch.board')->with('success', "Load {$load->load_number} returned to Planned.");
    }

    /**
     * SCR-052: Live Fleet Tracking Map.
     */
    public function map(Request $request): View|JsonResponse
    {
        // Active rolling loads with latest tracking ping
        $activeLoads = Load::with(['driver', 'truck', 'stops'])
            ->whereIn('status', [
                Load::STATUS_DISPATCHED,
                Load::STATUS_EN_ROUTE_TO_PICKUP,
                Load::STATUS_AT_PICKUP,
                Load::STATUS_LOADED,
                Load::STATUS_IN_TRANSIT,
                Load::STATUS_AT_DELIVERY,
            ])
            ->get();

        $loadMarkers = [];
        foreach ($activeLoads as $load) {
            $lastPing = $load->trackingEvents()->first();
            $pickup = $load->pickupStop();
            $delivery = $load->deliveryStop();

            $loadMarkers[] = [
                'load_id' => $load->id,
                'load_number' => $load->load_number,
                'status' => $load->status,
                'customer' => $load->customer->name ?? 'N/A',
                'driver' => $load->driver->full_name ?? 'N/A',
                'truck' => $load->truck->unit_number ?? 'N/A',
                'origin' => $pickup ? "{$pickup->city}, {$pickup->state}" : 'N/A',
                'dest' => $delivery ? "{$delivery->city}, {$delivery->state}" : 'N/A',
                'latitude' => $lastPing ? (float) $lastPing->latitude : 41.8781,
                'longitude' => $lastPing ? (float) $lastPing->longitude : -87.6298,
                'speed_mph' => $lastPing ? (float) $lastPing->speed_mph : 0,
                'recorded_at' => $lastPing ? $lastPing->recorded_at->diffForHumans() : 'No GPS pings yet',
            ];
        }

        if ($request->wantsJson()) {
            return response()->json($loadMarkers);
        }

        return view('dispatch.map', compact('activeLoads', 'loadMarkers'));
    }

    protected function authorizeTenantAccess($model): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $model->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
