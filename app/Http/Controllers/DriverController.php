<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Truck;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $query = Driver::query()
            ->with(['assignedTruck', 'qualifications'])
            ->withCount('loads')
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('cdl_number', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($driverType = $request->input('driver_type')) {
            $query->where('driver_type', $driverType);
        }

        $drivers = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($drivers);
        }

        return view('drivers.index', compact('drivers'));
    }

    public function create(): View
    {
        $availableTrucks = Truck::where('status', 'available')->orWhereNull('assigned_driver_id')->get();

        return view('drivers.create', compact('availableTrucks'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'driver_type' => ['required', 'string', 'in:company_driver,owner_operator,team_lead,team_co'],
            'pay_type' => ['required', 'string', 'in:per_mile,percentage,hourly,flat'],
            'pay_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'in:applicant,onboarding,active,on_leave,suspended,terminated'],
            'cdl_number' => ['nullable', 'string', 'max:50'],
            'cdl_state' => ['nullable', 'string', 'max:10'],
            'cdl_expiration_date' => ['nullable', 'date'],
            'medical_card_expiration_date' => ['nullable', 'date'],
            'hire_date' => ['nullable', 'date'],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
        ]);

        $truckId = $validated['truck_id'] ?? null;
        unset($validated['truck_id']);

        $validated['created_by'] = auth()->id();
        $driver = Driver::create($validated);

        if ($truckId) {
            Truck::where('id', $truckId)->update(['assigned_driver_id' => $driver->id]);
        }

        // Auto-create initial qualification records if CDL or Medical card dates provided
        if (! empty($validated['cdl_number'])) {
            $driver->qualifications()->create([
                'qualification_type' => 'cdl',
                'identifier_number' => $validated['cdl_number'],
                'issuing_authority' => $validated['cdl_state'] ?? 'USA',
                'expiration_date' => $validated['cdl_expiration_date'] ?? null,
                'verification_status' => 'verified',
                'verified_at' => now(),
                'verified_by' => auth()->id(),
            ]);
        }

        if (! empty($validated['medical_card_expiration_date'])) {
            $driver->qualifications()->create([
                'qualification_type' => 'medical_card',
                'expiration_date' => $validated['medical_card_expiration_date'],
                'verification_status' => 'verified',
                'verified_at' => now(),
                'verified_by' => auth()->id(),
            ]);
        }

        $this->auditService->log(
            action: 'driver.created',
            auditableType: Driver::class,
            auditableId: $driver->id,
            oldValues: null,
            newValues: $driver->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($driver, 201);
        }

        return redirect()->route('drivers.show', $driver)->with('success', 'Driver record created successfully.');
    }

    public function show(Request $request, Driver $driver): View|JsonResponse
    {
        $this->authorizeTenantAccess($driver);

        $driver->load(['assignedTruck', 'qualifications', 'loads' => fn ($q) => $q->latest()->take(10)]);

        if ($request->wantsJson()) {
            return response()->json($driver);
        }

        return view('drivers.show', compact('driver'));
    }

    public function edit(Driver $driver): View
    {
        $this->authorizeTenantAccess($driver);

        $availableTrucks = Truck::where('status', 'available')
            ->orWhere('assigned_driver_id', $driver->id)
            ->get();

        return view('drivers.edit', compact('driver', 'availableTrucks'));
    }

    public function update(Request $request, Driver $driver): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($driver);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'driver_type' => ['required', 'string', 'in:company_driver,owner_operator,team_lead,team_co'],
            'pay_type' => ['required', 'string', 'in:per_mile,percentage,hourly,flat'],
            'pay_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'in:applicant,onboarding,active,on_leave,suspended,terminated'],
            'cdl_number' => ['nullable', 'string', 'max:50'],
            'cdl_state' => ['nullable', 'string', 'max:10'],
            'cdl_expiration_date' => ['nullable', 'date'],
            'medical_card_expiration_date' => ['nullable', 'date'],
            'hire_date' => ['nullable', 'date'],
            'termination_date' => ['nullable', 'date'],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
        ]);

        $truckId = $validated['truck_id'] ?? null;
        unset($validated['truck_id']);

        $validated['updated_by'] = auth()->id();
        $oldValues = $driver->toArray();
        $driver->update($validated);

        // Update assigned truck
        Truck::where('assigned_driver_id', $driver->id)->update(['assigned_driver_id' => null]);
        if ($truckId) {
            Truck::where('id', $truckId)->update(['assigned_driver_id' => $driver->id]);
        }

        $this->auditService->log(
            action: 'driver.updated',
            auditableType: Driver::class,
            auditableId: $driver->id,
            oldValues: $oldValues,
            newValues: $driver->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($driver);
        }

        return redirect()->route('drivers.show', $driver)->with('success', 'Driver record updated successfully.');
    }

    public function destroy(Request $request, Driver $driver): RedirectResponse|JsonResponse
    {
        $driver->delete();

        $this->auditService->log(
            action: 'driver.deleted',
            auditableType: Driver::class,
            auditableId: $driver->id,
            oldValues: ['name' => $driver->full_name],
            newValues: null
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Driver deleted successfully.']);
        }

        return redirect()->route('drivers.index')->with('success', 'Driver deleted successfully.');
    }

    public function storeQualification(Request $request, Driver $driver): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'qualification_type' => ['required', 'string', 'max:50'],
            'identifier_number' => ['nullable', 'string', 'max:100'],
            'issuing_authority' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['nullable', 'date'],
            'expiration_date' => ['nullable', 'date'],
            'verification_status' => ['required', 'string', 'in:pending,verified,expired,rejected'],
        ]);

        if ($validated['verification_status'] === 'verified') {
            $validated['verified_at'] = now();
            $validated['verified_by'] = auth()->id();
        }

        $qualification = $driver->qualifications()->create($validated);

        if ($request->wantsJson()) {
            return response()->json($qualification, 201);
        }

        return back()->with('success', 'Qualification added successfully.');
    }

    protected function authorizeTenantAccess(Driver $driver): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $driver->organization_id !== $tenantId) {
            abort(404, 'Driver not found.');
        }
    }
}
