<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Organization;
use App\Models\Trailer;
use App\Models\Truck;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FleetController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    // Fleet Dashboard (Trucks & Trailers)
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);
        $selectedOrgId = $request->input('organization_id');
        $orgId = $isSuperAdmin ? ($selectedOrgId ?: null) : $user?->organization_id;

        $activeTab = $request->input('tab', 'trucks');
        if ($request->has('trailers_page') && ! $request->has('tab')) {
            $activeTab = 'trailers';
        }

        $search = $request->input('search');
        $status = $request->input('status');
        $equipmentType = $request->input('equipment_type');

        $trucksQuery = Truck::query()
            ->with(['assignedDriver', 'organization'])
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId));

        $trailersQuery = Trailer::query()
            ->with(['organization'])
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId));

        if ($search) {
            $trucksQuery->where(function ($q) use ($search) {
                $q->where('unit_number', 'like', "%{$search}%")
                    ->orWhere('vin', 'like', "%{$search}%")
                    ->orWhere('make', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('license_plate', 'like', "%{$search}%")
                    ->orWhereHas('assignedDriver', fn ($dq) => $dq->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
            });

            $trailersQuery->where(function ($q) use ($search) {
                $q->where('unit_number', 'like', "%{$search}%")
                    ->orWhere('vin', 'like', "%{$search}%")
                    ->orWhere('make', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('license_plate', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $trucksQuery->where('status', $status);
            $trailersQuery->where('status', $status);
        }

        if ($equipmentType) {
            if (in_array($equipmentType, ['semi_tractor', 'sleeper', 'day_cab', 'box_truck', 'hotshot'], true)) {
                $trucksQuery->where('truck_type', $equipmentType);
            } elseif (in_array($equipmentType, ['dry_van', 'reefer', 'flatbed', 'step_deck', 'lowboy', 'tanker'], true)) {
                $trailersQuery->where('trailer_type', $equipmentType);
            }
        }

        // CSV Exports
        if ($request->input('export') === 'trucks_csv') {
            $exportTrucks = (clone $trucksQuery)->latest()->get();
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="fleet_trucks_'.now()->format('Y-m-d_His').'.csv"',
            ];

            return response()->stream(function () use ($exportTrucks) {
                $file = fopen('php://output', 'w');
                fputcsv($file, [
                    'Unit #',
                    'VIN',
                    'Year',
                    'Make',
                    'Model',
                    'Type',
                    'Fuel',
                    'Status',
                    'Assigned Driver',
                    'Odometer',
                    'License Plate',
                    'State',
                    'Annual Inspection Exp',
                    'Registration Exp',
                ]);

                foreach ($exportTrucks as $truck) {
                    fputcsv($file, [
                        $truck->unit_number,
                        $truck->vin,
                        $truck->year,
                        $truck->make,
                        $truck->model,
                        $truck->truck_type,
                        $truck->fuel_type,
                        $truck->status,
                        $truck->assignedDriver?->full_name ?? 'Unassigned',
                        $truck->current_odometer,
                        $truck->license_plate,
                        $truck->license_plate_state,
                        $truck->annual_inspection_expiration_date?->format('Y-m-d') ?? 'Missing',
                        $truck->registration_expiration_date?->format('Y-m-d') ?? 'Missing',
                    ]);
                }
                fclose($file);
            }, 200, $headers);
        }

        if ($request->input('export') === 'trailers_csv') {
            $exportTrailers = (clone $trailersQuery)->latest()->get();
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="fleet_trailers_'.now()->format('Y-m-d_His').'.csv"',
            ];

            return response()->stream(function () use ($exportTrailers) {
                $file = fopen('php://output', 'w');
                fputcsv($file, [
                    'Unit #',
                    'VIN',
                    'Year',
                    'Make',
                    'Model',
                    'Trailer Type',
                    'Length (ft)',
                    'Liftgate',
                    'Status',
                    'License Plate',
                    'State',
                    'Annual Inspection Exp',
                    'Registration Exp',
                ]);

                foreach ($exportTrailers as $trailer) {
                    fputcsv($file, [
                        $trailer->unit_number,
                        $trailer->vin,
                        $trailer->year,
                        $trailer->make,
                        $trailer->model,
                        $trailer->trailer_type,
                        $trailer->length_feet,
                        $trailer->has_liftgate ? 'Yes' : 'No',
                        $trailer->status,
                        $trailer->license_plate,
                        $trailer->license_plate_state,
                        $trailer->annual_inspection_expiration_date?->format('Y-m-d') ?? 'Missing',
                        $trailer->registration_expiration_date?->format('Y-m-d') ?? 'Missing',
                    ]);
                }
                fclose($file);
            }, 200, $headers);
        }

        // Enterprise KPI Metrics
        $baseTrucks = Truck::query()->when($orgId, fn ($q) => $q->where('organization_id', $orgId));
        $baseTrailers = Trailer::query()->when($orgId, fn ($q) => $q->where('organization_id', $orgId));

        $totalTrucks = (clone $baseTrucks)->count();
        $activeNonRetiredTrucks = (clone $baseTrucks)->where('status', '!=', 'retired')->count();
        $assignedOrInServiceTrucks = (clone $baseTrucks)->whereIn('status', ['assigned', 'in_service'])->count();
        $availableTrucks = (clone $baseTrucks)->where('status', 'available')->count();
        $shopOrOosTrucks = (clone $baseTrucks)->whereIn('status', ['in_maintenance', 'out_of_service'])->count();

        $totalTrailers = (clone $baseTrailers)->count();
        $availableTrailers = (clone $baseTrailers)->where('status', 'available')->count();

        $warningThreshold = now()->addDays(30)->endOfDay();
        $expiringTrucks = (clone $baseTrucks)
            ->where('status', '!=', 'retired')
            ->where(function ($q) use ($warningThreshold) {
                $q->whereNull('annual_inspection_expiration_date')
                    ->orWhere('annual_inspection_expiration_date', '<=', $warningThreshold)
                    ->orWhere('registration_expiration_date', '<=', $warningThreshold);
            })
            ->count();

        $expiringTrailers = (clone $baseTrailers)
            ->where('status', '!=', 'retired')
            ->where(function ($q) use ($warningThreshold) {
                $q->whereNull('annual_inspection_expiration_date')
                    ->orWhere('annual_inspection_expiration_date', '<=', $warningThreshold)
                    ->orWhere('registration_expiration_date', '<=', $warningThreshold);
            })
            ->count();

        $metrics = [
            'total_trucks' => $totalTrucks,
            'available_trucks' => $availableTrucks,
            'active_on_load_trucks' => $assignedOrInServiceTrucks,
            'shop_or_oos_trucks' => $shopOrOosTrucks,
            'fleet_utilization_pct' => $activeNonRetiredTrucks > 0 ? round(($assignedOrInServiceTrucks / $activeNonRetiredTrucks) * 100, 1) : 0.0,
            'total_trailers' => $totalTrailers,
            'available_trailers' => $availableTrailers,
            'expiring_compliance_count' => $expiringTrucks + $expiringTrailers,
        ];

        $trucks = $trucksQuery->latest()->paginate(15, ['*'], 'trucks_page')->withQueryString();
        $trailers = $trailersQuery->latest()->paginate(15, ['*'], 'trailers_page')->withQueryString();

        $organizations = $isSuperAdmin ? Organization::orderBy('name')->get() : collect();

        if ($request->wantsJson()) {
            return response()->json([
                'trucks' => $trucks,
                'trailers' => $trailers,
                'metrics' => $metrics,
            ]);
        }

        return view('fleet.index', compact(
            'trucks',
            'trailers',
            'metrics',
            'organizations',
            'selectedOrgId',
            'isSuperAdmin',
            'activeTab'
        ));
    }

    // Trucks CRUD
    public function truckCreate(): View
    {
        $availableDrivers = Driver::where('status', 'active')->get();

        return view('fleet.trucks.create', compact('availableDrivers'));
    }

    public function truckStore(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'unit_number' => ['required', 'string', 'max:50'],
            'vin' => ['required', 'string', 'size:17'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 2)],
            'truck_type' => ['required', 'string', 'in:semi_tractor,sleeper,day_cab,box_truck,hotshot'],
            'license_plate' => ['nullable', 'string', 'max:30'],
            'license_plate_state' => ['nullable', 'string', 'max:10'],
            'registration_expiration_date' => ['nullable', 'date'],
            'annual_inspection_expiration_date' => ['nullable', 'date'],
            'insurance_expiration_date' => ['nullable', 'date'],
            'current_odometer' => ['required', 'integer', 'min:0'],
            'fuel_type' => ['required', 'string', 'in:diesel,electric,cng,hybrid'],
            'status' => ['required', 'string', 'in:available,assigned,in_service,in_maintenance,out_of_service,retired'],
            'assigned_driver_id' => ['nullable', 'uuid', 'exists:drivers,id'],
        ]);

        $truck = Truck::create($validated);

        $this->auditService->log(
            action: 'truck.created',
            auditableType: Truck::class,
            auditableId: $truck->id,
            oldValues: null,
            newValues: $truck->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($truck, 201);
        }

        return redirect()->route('fleet.index')->with('success', 'Truck unit registered successfully.');
    }

    public function truckShow(Request $request, Truck $truck): View|JsonResponse
    {
        $this->authorizeTruckAccess($truck);

        $truck->load(['assignedDriver', 'loads' => fn ($q) => $q->latest()->take(10)]);

        if ($request->wantsJson()) {
            return response()->json($truck);
        }

        return view('fleet.trucks.show', compact('truck'));
    }

    public function truckEdit(Truck $truck): View
    {
        $this->authorizeTruckAccess($truck);

        $availableDrivers = Driver::where('status', 'active')->get();

        return view('fleet.trucks.edit', compact('truck', 'availableDrivers'));
    }

    public function truckUpdate(Request $request, Truck $truck): RedirectResponse|JsonResponse
    {
        $this->authorizeTruckAccess($truck);

        $validated = $request->validate([
            'unit_number' => ['required', 'string', 'max:50'],
            'vin' => ['required', 'string', 'size:17'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 2)],
            'truck_type' => ['required', 'string', 'in:semi_tractor,sleeper,day_cab,box_truck,hotshot'],
            'license_plate' => ['nullable', 'string', 'max:30'],
            'license_plate_state' => ['nullable', 'string', 'max:10'],
            'registration_expiration_date' => ['nullable', 'date'],
            'annual_inspection_expiration_date' => ['nullable', 'date'],
            'insurance_expiration_date' => ['nullable', 'date'],
            'current_odometer' => ['required', 'integer', 'min:0'],
            'fuel_type' => ['required', 'string', 'in:diesel,electric,cng,hybrid'],
            'status' => ['required', 'string', 'in:available,assigned,in_service,in_maintenance,out_of_service,retired'],
            'assigned_driver_id' => ['nullable', 'uuid', 'exists:drivers,id'],
        ]);

        $oldValues = $truck->toArray();
        $truck->update($validated);

        $this->auditService->log(
            action: 'truck.updated',
            auditableType: Truck::class,
            auditableId: $truck->id,
            oldValues: $oldValues,
            newValues: $truck->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($truck);
        }

        return redirect()->route('fleet.index')->with('success', 'Truck unit updated successfully.');
    }

    public function truckDestroy(Request $request, Truck $truck): RedirectResponse|JsonResponse
    {
        $truck->delete();

        $this->auditService->log(
            action: 'truck.deleted',
            auditableType: Truck::class,
            auditableId: $truck->id,
            oldValues: ['unit_number' => $truck->unit_number],
            newValues: null
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Truck unit deleted successfully.']);
        }

        return redirect()->route('fleet.index')->with('success', 'Truck unit deleted successfully.');
    }

    // Trailers CRUD
    public function trailerCreate(): View
    {
        return view('fleet.trailers.create');
    }

    public function trailerStore(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'unit_number' => ['required', 'string', 'max:50'],
            'vin' => ['nullable', 'string', 'max:20'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 2)],
            'trailer_type' => ['required', 'string', 'in:dry_van,reefer,flatbed,step_deck,lowboy,tanker'],
            'length_feet' => ['required', 'integer', 'min:20', 'max:65'],
            'has_liftgate' => ['boolean'],
            'license_plate' => ['nullable', 'string', 'max:30'],
            'license_plate_state' => ['nullable', 'string', 'max:10'],
            'registration_expiration_date' => ['nullable', 'date'],
            'annual_inspection_expiration_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:available,assigned,in_service,in_maintenance,out_of_service,retired'],
        ]);

        $validated['has_liftgate'] = $request->boolean('has_liftgate');
        $trailer = Trailer::create($validated);

        $this->auditService->log(
            action: 'trailer.created',
            auditableType: Trailer::class,
            auditableId: $trailer->id,
            oldValues: null,
            newValues: $trailer->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($trailer, 201);
        }

        return redirect()->route('fleet.index')->with('success', 'Trailer unit registered successfully.');
    }

    public function trailerShow(Request $request, Trailer $trailer): View|JsonResponse
    {
        $this->authorizeTrailerAccess($trailer);

        $trailer->load(['loads' => fn ($q) => $q->latest()->take(10)]);

        if ($request->wantsJson()) {
            return response()->json($trailer);
        }

        return view('fleet.trailers.show', compact('trailer'));
    }

    public function trailerEdit(Trailer $trailer): View
    {
        $this->authorizeTrailerAccess($trailer);

        return view('fleet.trailers.edit', compact('trailer'));
    }

    public function trailerUpdate(Request $request, Trailer $trailer): RedirectResponse|JsonResponse
    {
        $this->authorizeTrailerAccess($trailer);

        $validated = $request->validate([
            'unit_number' => ['required', 'string', 'max:50'],
            'vin' => ['nullable', 'string', 'max:20'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 2)],
            'trailer_type' => ['required', 'string', 'in:dry_van,reefer,flatbed,step_deck,lowboy,tanker'],
            'length_feet' => ['required', 'integer', 'min:20', 'max:65'],
            'has_liftgate' => ['boolean'],
            'license_plate' => ['nullable', 'string', 'max:30'],
            'license_plate_state' => ['nullable', 'string', 'max:10'],
            'registration_expiration_date' => ['nullable', 'date'],
            'annual_inspection_expiration_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:available,assigned,in_service,in_maintenance,out_of_service,retired'],
        ]);

        $validated['has_liftgate'] = $request->boolean('has_liftgate');
        $oldValues = $trailer->toArray();
        $trailer->update($validated);

        $this->auditService->log(
            action: 'trailer.updated',
            auditableType: Trailer::class,
            auditableId: $trailer->id,
            oldValues: $oldValues,
            newValues: $trailer->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($trailer);
        }

        return redirect()->route('fleet.index')->with('success', 'Trailer unit updated successfully.');
    }

    public function trailerDestroy(Request $request, Trailer $trailer): RedirectResponse|JsonResponse
    {
        $trailer->delete();

        $this->auditService->log(
            action: 'trailer.deleted',
            auditableType: Trailer::class,
            auditableId: $trailer->id,
            oldValues: ['unit_number' => $trailer->unit_number],
            newValues: null
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Trailer unit deleted successfully.']);
        }

        return redirect()->route('fleet.index')->with('success', 'Trailer unit deleted successfully.');
    }

    protected function authorizeTruckAccess(Truck $truck): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $truck->organization_id !== $tenantId) {
            abort(404, 'Truck not found.');
        }
    }

    protected function authorizeTrailerAccess(Trailer $trailer): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $trailer->organization_id !== $tenantId) {
            abort(404, 'Trailer not found.');
        }
    }
}
