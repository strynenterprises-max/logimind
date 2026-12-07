<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\InspectionDefect;
use App\Models\Trailer;
use App\Models\Truck;
use App\Models\VehicleInspection;
use App\Models\WorkOrder;
use App\Services\MaintenanceAndSafetyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleInspectionController extends Controller
{
    public function __construct(
        protected MaintenanceAndSafetyService $maintenanceService
    ) {}

    /**
     * INS-01 & DVIR Register.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = VehicleInspection::with(['driver', 'truck', 'trailer', 'defects'])
            ->latest('inspected_at');

        if ($type = $request->input('inspection_type')) {
            $query->where('inspection_type', $type);
        }

        if ($status = $request->input('condition_status')) {
            $query->where('condition_status', $status);
        }

        if ($request->boolean('has_defects')) {
            $query->where('condition_status', '!=', VehicleInspection::CONDITION_SATISFACTORY);
        }

        $inspections = $query->paginate(15)->withQueryString();

        $metrics = [
            'total_inspections' => VehicleInspection::count(),
            'satisfactory_total' => VehicleInspection::where('condition_status', VehicleInspection::CONDITION_SATISFACTORY)->count(),
            'uncorrected_defects' => VehicleInspection::where('condition_status', VehicleInspection::CONDITION_DEFECTS_UNCORRECTED)->count(),
            'critical_out_of_service' => VehicleInspection::where('has_critical_defects', true)->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'inspections' => $inspections,
                'metrics' => $metrics,
            ]);
        }

        return view('safety.dvir.index', compact('inspections', 'metrics'));
    }

    /**
     * Create inspection form.
     */
    public function create(): View
    {
        $drivers = Driver::where('status', 'active')->orderBy('first_name')->get();
        $trucks = Truck::orderBy('unit_number')->get();
        $trailers = Trailer::orderBy('unit_number')->get();

        return view('safety.dvir.create', compact('drivers', 'trucks', 'trailers'));
    }

    /**
     * INS-01: Store Vehicle Inspection (DVIR).
     * Enforces BR-014 (Critical defects automatically flag truck out_of_service).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'uuid', 'exists:drivers,id'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'trailer_id' => ['nullable', 'uuid', 'exists:trailers,id'],
            'inspection_type' => ['required', 'string', 'in:pre_trip,post_trip,dot_roadside'],
            'odometer_reading' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'defects' => ['nullable', 'array'],
            'defects.*.component' => ['required_with:defects', 'string', 'max:50'],
            'defects.*.severity' => ['required_with:defects', 'string', 'in:minor,major,critical_out_of_service'],
            'defects.*.description' => ['required_with:defects', 'string', 'max:500'],
        ]);

        $inspection = $this->maintenanceService->recordDvir($validated, auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Vehicle inspection recorded successfully.',
                'inspection' => $inspection->load(['driver', 'truck', 'defects']),
            ], 201);
        }

        return redirect()->route('safety.dvir.show', $inspection)->with('success', "DVIR {$inspection->inspection_number} logged.");
    }

    /**
     * View inspection.
     */
    public function show(Request $request, VehicleInspection $inspection): View|JsonResponse
    {
        $this->authorizeTenantAccess($inspection);

        $inspection->load(['driver', 'truck', 'trailer', 'defects.mechanic', 'defects.workOrder']);

        $openWorkOrders = WorkOrder::where('status', '!=', WorkOrder::STATUS_COMPLETED)->get();

        if ($request->wantsJson()) {
            return response()->json($inspection);
        }

        return view('safety.dvir.show', compact('inspection', 'openWorkOrders'));
    }

    /**
     * Correct an inspection defect.
     */
    public function correctDefect(Request $request, InspectionDefect $defect): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($defect->inspection);

        $validated = $request->validate([
            'mechanic_signature_name' => ['nullable', 'string', 'max:100'],
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
        ]);

        $workOrder = ! empty($validated['work_order_id']) ? WorkOrder::find($validated['work_order_id']) : null;

        $this->maintenanceService->correctDefect(
            defect: $defect,
            mechanic: auth()->user(),
            mechanicSignature: $validated['mechanic_signature_name'] ?? null,
            workOrder: $workOrder
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Defect marked as corrected.',
                'defect' => $defect->fresh(),
            ]);
        }

        return back()->with('success', "Defect on component [{$defect->component}] marked as corrected.");
    }

    protected function authorizeTenantAccess(VehicleInspection $inspection): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $inspection->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
