<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Organization;
use App\Models\Trailer;
use App\Models\Truck;
use App\Services\AuditService;
use App\Services\LoadNumberService;
use App\Services\LoadStateMachineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoadController extends Controller
{
    public function __construct(
        protected LoadNumberService $loadNumberService,
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * Interactive Enterprise Load Board.
     */
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);
        $selectedOrgId = $request->input('organization_id');
        $orgId = $isSuperAdmin ? ($selectedOrgId ?: null) : $user?->organization_id;

        $query = Load::query()
            ->with(['customer', 'driver', 'truck', 'trailer', 'stops', 'organization'])
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId));

        // Quick status tab filters
        $tab = $request->input('tab', 'all');
        if ($tab === 'active') {
            $query->whereNotIn('status', [Load::STATUS_PAID, Load::STATUS_CANCELLED]);
        } elseif ($tab === 'booked_planned') {
            $query->whereIn('status', [Load::STATUS_BOOKED, Load::STATUS_PLANNED, Load::STATUS_ASSIGNED]);
        } elseif ($tab === 'rolling') {
            $query->whereIn('status', [
                Load::STATUS_DISPATCHED,
                Load::STATUS_EN_ROUTE_TO_PICKUP,
                Load::STATUS_AT_PICKUP,
                Load::STATUS_LOADED,
                Load::STATUS_IN_TRANSIT,
                Load::STATUS_AT_DELIVERY,
            ]);
        } elseif ($tab === 'pod_pending') {
            $query->whereIn('status', [Load::STATUS_DELIVERED, Load::STATUS_POD_PENDING, Load::STATUS_POD_RECEIVED]);
        } elseif ($tab === 'ready_to_invoice') {
            $query->where('status', Load::STATUS_READY_TO_INVOICE);
        } elseif ($tab === 'exceptions') {
            $query->where('status', Load::STATUS_EXCEPTION);
        } elseif ($tab === 'completed') {
            $query->whereIn('status', [Load::STATUS_INVOICED, Load::STATUS_PAID]);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('load_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('driver', fn ($dq) => $dq->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('stops', fn ($sq) => $sq->where('city', 'like', "%{$search}%")->orWhere('state', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($equipmentType = $request->input('equipment_type')) {
            $query->where('equipment_type', $equipmentType);
        }

        // CSV Export capability
        if ($request->input('export') === 'csv') {
            $exportLoads = (clone $query)->orderByDesc('created_at')->get();
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="loads_export_'.now()->format('Y-m-d_His').'.csv"',
            ];

            return response()->stream(function () use ($exportLoads) {
                $file = fopen('php://output', 'w');
                fputcsv($file, [
                    'Load Number',
                    'Reference #',
                    'Status',
                    'Customer',
                    'Origin City/State',
                    'Destination City/State',
                    'Total Miles',
                    'Driver',
                    'Truck',
                    'Trailer',
                    'Equipment',
                    'Base Rate',
                    'Total Rate',
                    'Created At',
                ]);

                foreach ($exportLoads as $ld) {
                    $origin = $ld->pickupStop();
                    $dest = $ld->deliveryStop();
                    fputcsv($file, [
                        $ld->load_number,
                        $ld->reference_number ?? '',
                        $ld->status,
                        $ld->customer?->name ?? 'N/A',
                        $origin ? "{$origin->city}, {$origin->state}" : '',
                        $dest ? "{$dest->city}, {$dest->state}" : '',
                        $ld->total_miles,
                        $ld->driver?->full_name ?? 'Unassigned',
                        $ld->truck?->unit_number ?? 'None',
                        $ld->trailer?->unit_number ?? 'None',
                        $ld->equipment_type,
                        $ld->base_rate,
                        $ld->total_rate,
                        $ld->created_at->format('Y-m-d H:i'),
                    ]);
                }
                fclose($file);
            }, 200, $headers);
        }

        // Metrics for summary cards on board
        $baseMetricsQuery = Load::query()->when($orgId, fn ($q) => $q->where('organization_id', $orgId));
        $metrics = [
            'total_active' => (clone $baseMetricsQuery)->whereNotIn('status', [Load::STATUS_PAID, Load::STATUS_CANCELLED])->count(),
            'active_revenue' => (clone $baseMetricsQuery)->whereNotIn('status', [Load::STATUS_PAID, Load::STATUS_CANCELLED])->sum('total_rate'),
            'dispatched' => (clone $baseMetricsQuery)->whereIn('status', [
                Load::STATUS_DISPATCHED,
                Load::STATUS_EN_ROUTE_TO_PICKUP,
                Load::STATUS_AT_PICKUP,
                Load::STATUS_LOADED,
                Load::STATUS_IN_TRANSIT,
                Load::STATUS_AT_DELIVERY,
            ])->count(),
            'pod_pending' => (clone $baseMetricsQuery)->whereIn('status', [Load::STATUS_DELIVERED, Load::STATUS_POD_PENDING, Load::STATUS_POD_RECEIVED])->count(),
            'ready_to_invoice' => (clone $baseMetricsQuery)->where('status', Load::STATUS_READY_TO_INVOICE)->count(),
            'ready_to_invoice_value' => (clone $baseMetricsQuery)->where('status', Load::STATUS_READY_TO_INVOICE)->sum('total_rate'),
            'exception_count' => (clone $baseMetricsQuery)->where('status', Load::STATUS_EXCEPTION)->count(),
        ];

        // Sorting
        $sort = $request->input('sort', 'newest');
        if ($sort === 'rate_desc') {
            $query->orderByDesc('total_rate');
        } elseif ($sort === 'miles_desc') {
            $query->orderByDesc('total_miles');
        } elseif ($sort === 'oldest') {
            $query->oldest();
        } else {
            $query->latest();
        }

        $loads = $query->paginate(15)->withQueryString();

        $customers = Customer::when($orgId, fn ($q) => $q->where('organization_id', $orgId))->orderBy('name')->get();
        $organizations = $isSuperAdmin ? Organization::orderBy('name')->get() : collect();

        if ($request->wantsJson()) {
            return response()->json([
                'loads' => $loads,
                'metrics' => $metrics,
            ]);
        }

        return view('loads.index', compact(
            'loads',
            'metrics',
            'customers',
            'organizations',
            'selectedOrgId',
            'isSuperAdmin',
            'tab'
        ));
    }

    /**
     * SCR-011: Load Builder Form.
     */
    public function create(): View
    {
        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $drivers = Driver::where('status', 'active')->orderBy('first_name')->get();
        $trucks = Truck::where('status', 'available')->orderBy('unit_number')->get();
        $trailers = Trailer::where('status', 'available')->orderBy('unit_number')->get();

        return view('loads.create', compact('customers', 'drivers', 'trucks', 'trailers'));
    }

    /**
     * LOD-01: Create new load with stops and commodities.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'equipment_type' => ['required', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'in:draft,quoted,booked'],
            'total_miles' => ['nullable', 'numeric', 'min:0'],
            'empty_miles' => ['nullable', 'numeric', 'min:0'],
            'base_rate' => ['required', 'numeric', 'min:0'],
            'fuel_surcharge' => ['nullable', 'numeric', 'min:0'],
            'accessorial_rate' => ['nullable', 'numeric', 'min:0'],
            'driver_id' => ['nullable', 'uuid', 'exists:drivers,id'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'trailer_id' => ['nullable', 'uuid', 'exists:trailers,id'],
            'special_instructions' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],

            // Stops validation
            'stops' => ['required', 'array', 'min:2'],
            'stops.*.stop_sequence' => ['required', 'integer'],
            'stops.*.stop_type' => ['required', 'string', 'in:pickup,delivery,waypoint'],
            'stops.*.facility_name' => ['required', 'string', 'max:255'],
            'stops.*.address_line1' => ['required', 'string', 'max:255'],
            'stops.*.city' => ['required', 'string', 'max:100'],
            'stops.*.state' => ['required', 'string', 'max:10'],
            'stops.*.postal_code' => ['required', 'string', 'max:20'],
            'stops.*.appointment_window_start' => ['nullable', 'date'],
            'stops.*.appointment_window_end' => ['nullable', 'date'],
            'stops.*.contact_name' => ['nullable', 'string', 'max:100'],
            'stops.*.contact_phone' => ['nullable', 'string', 'max:50'],
            'stops.*.reference_numbers' => ['nullable', 'string', 'max:100'],

            // Commodities
            'commodities' => ['nullable', 'array'],
            'commodities.*.description' => ['required_with:commodities', 'string', 'max:255'],
            'commodities.*.weight_lbs' => ['nullable', 'numeric', 'min:0'],
            'commodities.*.piece_count' => ['nullable', 'integer', 'min:0'],
            'commodities.*.packaging_type' => ['nullable', 'string', 'max:30'],
            'commodities.*.is_hazardous' => ['boolean'],
            'commodities.*.temperature_required' => ['nullable', 'numeric'],
        ]);

        $organizationId = auth()->user()->organization_id;
        $loadNumber = $this->loadNumberService->generate($organizationId);

        $load = DB::transaction(function () use ($validated, $organizationId, $loadNumber) {
            $baseRate = (float) $validated['base_rate'];
            $fsc = (float) ($validated['fuel_surcharge'] ?? 0);
            $accessorial = (float) ($validated['accessorial_rate'] ?? 0);
            $totalRate = round($baseRate + $fsc + $accessorial, 2);

            $initialStatus = $validated['status'] ?? Load::STATUS_DRAFT;

            $load = Load::create([
                'organization_id' => $organizationId,
                'load_number' => $loadNumber,
                'customer_id' => $validated['customer_id'],
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => $initialStatus,
                'equipment_type' => $validated['equipment_type'],
                'total_miles' => $validated['total_miles'] ?? 0.00,
                'empty_miles' => $validated['empty_miles'] ?? 0.00,
                'base_rate' => $baseRate,
                'fuel_surcharge' => $fsc,
                'accessorial_rate' => $accessorial,
                'total_rate' => $totalRate,
                'currency' => 'USD',
                'driver_id' => $validated['driver_id'] ?? null,
                'truck_id' => $validated['truck_id'] ?? null,
                'trailer_id' => $validated['trailer_id'] ?? null,
                'dispatcher_id' => auth()->id(),
                'special_instructions' => $validated['special_instructions'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Create stops
            foreach ($validated['stops'] as $stopData) {
                $load->stops()->create([
                    'organization_id' => $organizationId,
                    'stop_sequence' => $stopData['stop_sequence'],
                    'stop_type' => $stopData['stop_type'],
                    'facility_name' => $stopData['facility_name'],
                    'address_line1' => $stopData['address_line1'],
                    'city' => $stopData['city'],
                    'state' => $stopData['state'],
                    'postal_code' => $stopData['postal_code'],
                    'appointment_window_start' => $stopData['appointment_window_start'] ?? null,
                    'appointment_window_end' => $stopData['appointment_window_end'] ?? null,
                    'contact_name' => $stopData['contact_name'] ?? null,
                    'contact_phone' => $stopData['contact_phone'] ?? null,
                    'reference_numbers' => $stopData['reference_numbers'] ?? null,
                    'status' => 'pending',
                ]);
            }

            // Create commodities
            if (! empty($validated['commodities'])) {
                foreach ($validated['commodities'] as $commData) {
                    $load->commodities()->create([
                        'organization_id' => $organizationId,
                        'description' => $commData['description'],
                        'weight_lbs' => $commData['weight_lbs'] ?? null,
                        'piece_count' => $commData['piece_count'] ?? null,
                        'packaging_type' => $commData['packaging_type'] ?? 'pallets',
                        'is_hazardous' => ! empty($commData['is_hazardous']),
                        'temperature_required' => $commData['temperature_required'] ?? null,
                    ]);
                }
            }

            // Initial status history
            $load->statusHistory()->create([
                'organization_id' => $organizationId,
                'actor_id' => auth()->id(),
                'from_status' => null,
                'to_status' => $initialStatus,
                'reason' => 'Initial load creation',
                'created_at' => now(),
            ]);

            return $load;
        });

        $this->auditService->log(
            action: 'load.created',
            auditableType: Load::class,
            auditableId: $load->id,
            oldValues: null,
            newValues: ['load_number' => $load->load_number, 'status' => $load->status]
        );

        if ($request->wantsJson()) {
            return response()->json($load->load(['stops', 'commodities']), 201);
        }

        return redirect()->route('loads.show', $load)->with('success', "Load {$load->load_number} created successfully.");
    }

    /**
     * LOD-02 & SCR-012: Master Load Detail View.
     */
    public function show(Request $request, Load $load): View|JsonResponse
    {
        $this->authorizeTenantAccess($load);

        $load->load([
            'customer',
            'driver',
            'truck',
            'trailer',
            'dispatcher',
            'stops',
            'commodities',
            'documents',
            'statusHistory.actor',
        ]);

        $allowedTransitions = $this->stateMachineService->getAllowedTransitions($load);

        if ($request->wantsJson()) {
            return response()->json([
                'load' => $load,
                'allowed_transitions' => $allowedTransitions,
            ]);
        }

        return view('loads.show', compact('load', 'allowedTransitions'));
    }

    /**
     * Edit load details.
     */
    public function edit(Load $load): View
    {
        $this->authorizeTenantAccess($load);

        if (in_array($load->status, [Load::STATUS_INVOICED, Load::STATUS_PAID], true)) {
            abort(422, 'Cannot edit load details once invoiced or paid. Please void invoice first.');
        }

        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $drivers = Driver::where('status', 'active')->orderBy('first_name')->get();
        $trucks = Truck::where('status', 'available')->orWhere('id', $load->truck_id)->orderBy('unit_number')->get();
        $trailers = Trailer::where('status', 'available')->orWhere('id', $load->trailer_id)->orderBy('unit_number')->get();

        return view('loads.edit', compact('load', 'customers', 'drivers', 'trucks', 'trailers'));
    }

    /**
     * LOD-02: Update load details.
     */
    public function update(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($load);

        if (in_array($load->status, [Load::STATUS_INVOICED, Load::STATUS_PAID], true)) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Cannot update load after invoicing.'], 422);
            }

            return back()->withErrors(['status' => 'Cannot edit load details once invoiced or paid.']);
        }

        $validated = $request->validate([
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'equipment_type' => ['required', 'string', 'max:50'],
            'total_miles' => ['nullable', 'numeric', 'min:0'],
            'empty_miles' => ['nullable', 'numeric', 'min:0'],
            'base_rate' => ['required', 'numeric', 'min:0'],
            'fuel_surcharge' => ['nullable', 'numeric', 'min:0'],
            'accessorial_rate' => ['nullable', 'numeric', 'min:0'],
            'driver_id' => ['nullable', 'uuid', 'exists:drivers,id'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'trailer_id' => ['nullable', 'uuid', 'exists:trailers,id'],
            'special_instructions' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
        ]);

        $baseRate = (float) $validated['base_rate'];
        $fsc = (float) ($validated['fuel_surcharge'] ?? 0);
        $accessorial = (float) ($validated['accessorial_rate'] ?? 0);
        $validated['total_rate'] = round($baseRate + $fsc + $accessorial, 2);
        $validated['updated_by'] = auth()->id();

        $oldValues = $load->toArray();
        $load->update($validated);

        $this->auditService->log(
            action: 'load.updated',
            auditableType: Load::class,
            auditableId: $load->id,
            oldValues: $oldValues,
            newValues: $load->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($load);
        }

        return redirect()->route('loads.show', $load)->with('success', "Load {$load->load_number} updated successfully.");
    }

    /**
     * LOD-03: Execute load status transition (Enforcing BR-004).
     */
    public function updateStatus(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($load);

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        try {
            $this->stateMachineService->transition(
                load: $load,
                targetStatus: $validated['status'],
                actor: auth()->user(),
                reason: $validated['reason'] ?? null,
                latitude: $validated['latitude'] ?? null,
                longitude: $validated['longitude'] ?? null
            );
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                    'allowed_transitions' => $this->stateMachineService->getAllowedTransitions($load),
                ], 422);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Load status updated to {$load->status}",
                'load' => $load,
                'allowed_transitions' => $this->stateMachineService->getAllowedTransitions($load),
            ]);
        }

        return redirect()->route('loads.show', $load)->with('success', "Load status updated to {$load->status}.");
    }

    /**
     * Cancel or soft delete draft load.
     */
    public function destroy(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($load);

        if ($load->status !== Load::STATUS_DRAFT) {
            // Must use transition to cancel
            try {
                $this->stateMachineService->transition($load, Load::STATUS_CANCELLED, auth()->user(), 'User requested cancellation');
            } catch (ValidationException $e) {
                if ($request->wantsJson()) {
                    return response()->json(['error' => $e->getMessage()], 422);
                }

                return back()->withErrors($e->errors());
            }

            return redirect()->route('loads.index')->with('success', "Load {$load->load_number} cancelled.");
        }

        $load->delete();

        $this->auditService->log(
            action: 'load.deleted',
            auditableType: Load::class,
            auditableId: $load->id,
            oldValues: ['load_number' => $load->load_number],
            newValues: null
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Draft load deleted successfully.']);
        }

        return redirect()->route('loads.index')->with('success', "Load {$load->load_number} deleted successfully.");
    }

    protected function authorizeTenantAccess(Load $load): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $load->organization_id !== $tenantId) {
            abort(404, 'Load not found.');
        }
    }
}
