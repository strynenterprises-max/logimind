<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\CustomerLocation;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $query = Customer::query()
            ->withCount(['loads', 'contacts', 'locations'])
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('billing_email', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $customers = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($customers);
        }

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:active,inactive,hold,lead'],
            'billing_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'payment_terms_days' => ['required', 'integer', 'min:0'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'exempt_pod_requirement' => ['boolean'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:10'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['exempt_pod_requirement'] = $request->boolean('exempt_pod_requirement');
        $validated['created_by'] = auth()->id();

        $customer = Customer::create($validated);

        // Optional primary contact
        if ($request->filled('contact_first_name')) {
            CustomerContact::create([
                'organization_id' => $customer->organization_id,
                'customer_id' => $customer->id,
                'first_name' => $request->input('contact_first_name'),
                'last_name' => $request->input('contact_last_name', ''),
                'email' => $request->input('contact_email'),
                'phone' => $request->input('contact_phone'),
                'is_primary' => true,
            ]);
        }

        // Optional primary location
        if ($request->filled('location_name')) {
            CustomerLocation::create([
                'organization_id' => $customer->organization_id,
                'customer_id' => $customer->id,
                'location_name' => $request->input('location_name'),
                'address_line1' => $request->input('location_address_line1', $customer->address_line1 ?? ''),
                'city' => $request->input('location_city', $customer->city ?? ''),
                'state' => $request->input('location_state', $customer->state ?? ''),
                'postal_code' => $request->input('location_postal_code', $customer->postal_code ?? ''),
            ]);
        }

        $this->auditService->log(
            action: 'customer.created',
            auditableType: Customer::class,
            auditableId: $customer->id,
            oldValues: null,
            newValues: $customer->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($customer, 201);
        }

        return redirect()->route('customers.show', $customer)->with('success', 'Customer created successfully.');
    }

    public function show(Request $request, Customer $customer): View|JsonResponse
    {
        $this->authorizeTenantAccess($customer);

        $customer->load(['contacts', 'locations', 'rateAgreements', 'loads' => fn ($q) => $q->latest()->take(10)]);

        if ($request->wantsJson()) {
            return response()->json($customer);
        }

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        $this->authorizeTenantAccess($customer);

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($customer);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:active,inactive,hold,lead'],
            'billing_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'payment_terms_days' => ['required', 'integer', 'min:0'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'exempt_pod_requirement' => ['boolean'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:10'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['exempt_pod_requirement'] = $request->boolean('exempt_pod_requirement');
        $validated['updated_by'] = auth()->id();

        $oldValues = $customer->toArray();
        $customer->update($validated);

        $this->auditService->log(
            action: 'customer.updated',
            auditableType: Customer::class,
            auditableId: $customer->id,
            oldValues: $oldValues,
            newValues: $customer->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($customer);
        }

        return redirect()->route('customers.show', $customer)->with('success', 'Customer updated successfully.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $customer->delete();

        $this->auditService->log(
            action: 'customer.deleted',
            auditableType: Customer::class,
            auditableId: $customer->id,
            oldValues: ['name' => $customer->name],
            newValues: null
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Customer deleted successfully.']);
        }

        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }

    public function storeContact(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_primary' => ['boolean'],
            'is_billing' => ['boolean'],
        ]);

        $contact = $customer->contacts()->create($validated);

        if ($request->wantsJson()) {
            return response()->json($contact, 201);
        }

        return back()->with('success', 'Contact added successfully.');
    }

    public function storeLocation(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'location_name' => ['required', 'string', 'max:255'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:10'],
            'postal_code' => ['required', 'string', 'max:20'],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $location = $customer->locations()->create($validated);

        if ($request->wantsJson()) {
            return response()->json($location, 201);
        }

        return back()->with('success', 'Location added successfully.');
    }

    public function storeRateAgreement(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'lane_origin_city' => ['nullable', 'string', 'max:100'],
            'lane_origin_state' => ['nullable', 'string', 'max:10'],
            'lane_dest_city' => ['nullable', 'string', 'max:100'],
            'lane_dest_state' => ['nullable', 'string', 'max:10'],
            'equipment_type' => ['required', 'string', 'max:50'],
            'rate_type' => ['required', 'string', 'in:flat,per_mile'],
            'base_rate' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
        ]);

        $rate = $customer->rateAgreements()->create($validated);

        if ($request->wantsJson()) {
            return response()->json($rate, 201);
        }

        return back()->with('success', 'Rate agreement added successfully.');
    }

    protected function authorizeTenantAccess(Customer $customer): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $customer->organization_id !== $tenantId) {
            abort(404, 'Customer not found.');
        }
    }
}
