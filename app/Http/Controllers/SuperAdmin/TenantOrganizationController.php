<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantOrganizationController extends Controller
{
    public function __construct(
        protected TenantProvisioningService $provisioningService
    ) {}

    /**
     * ORG-01: List tenant organizations (Super Admin only).
     */
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $query = Organization::query()
            ->withCount(['users', 'trucks', 'loads'])
            ->with(['settings']);

        // Search Query
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('dot_number', 'like', "%{$search}%")
                    ->orWhere('mc_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('state', 'like', "%{$search}%");
            });
        }

        // Status Filter
        $status = $request->input('status', 'all');
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        // Sorting
        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            'users_desc' => $query->orderBy('users_count', 'desc'),
            'oldest' => $query->oldest(),
            default => $query->latest(),
        };

        // CSV Export Feature
        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($query) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'ID',
                    'Carrier Name',
                    'Slug',
                    'Status',
                    'USDOT Number',
                    'MC Number',
                    'Contact Email',
                    'Phone',
                    'City',
                    'State',
                    'Postal Code',
                    'Country',
                    'Users Count',
                    'Trucks Count',
                    'Loads Count',
                    'Created At',
                ]);

                $query->chunk(100, function ($batch) use ($handle) {
                    foreach ($batch as $org) {
                        fputcsv($handle, [
                            $org->id,
                            $org->name,
                            $org->slug,
                            $org->status,
                            $org->dot_number ?? '—',
                            $org->mc_number ?? '—',
                            $org->email ?? '—',
                            $org->phone ?? '—',
                            $org->city ?? '—',
                            $org->state ?? '—',
                            $org->postal_code ?? '—',
                            $org->country ?? 'USA',
                            $org->users_count,
                            $org->trucks_count,
                            $org->loads_count,
                            $org->created_at?->toIso8601String(),
                        ]);
                    }
                });

                fclose($handle);
            }, 'logimind_carrier_tenants_'.date('Y_m_d_His').'.csv', [
                'Content-Type' => 'text/csv',
            ]);
        }

        $organizations = $query->paginate(15)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($organizations);
        }

        // Metrics for Overview KPI Cards
        $metrics = [
            'total' => Organization::count(),
            'active' => Organization::where('status', 'active')->count(),
            'suspended' => Organization::where('status', 'suspended')->count(),
            'trial' => Organization::where('status', 'trial')->count(),
            'total_users' => User::whereNotNull('organization_id')->count(),
            'with_dot' => Organization::whereNotNull('dot_number')->where('dot_number', '!=', '')->count(),
        ];

        return view('superadmin.organizations.index', compact('organizations', 'metrics', 'status', 'sort', 'search'));
    }

    /**
     * ORG-01: Provision a new tenant organization.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'dot_number' => ['nullable', 'string', 'max:50'],
            'mc_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:50'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'owner_first_name' => ['required', 'string', 'max:100'],
            'owner_last_name' => ['required', 'string', 'max:100'],
            'owner_email' => ['required', 'email', 'unique:users,email'],
            'owner_password' => ['nullable', 'string', 'min:8'],
        ]);

        $result = $this->provisioningService->provision($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Organization provisioned successfully.',
                'organization' => $result['organization'],
                'owner' => $result['owner'],
            ], 201);
        }

        $redirectRoute = $request->routeIs('admin.*')
            ? 'admin.organizations.index'
            : 'superadmin.organizations.index';

        return redirect()->route($redirectRoute)
            ->with('success', "Tenant organization [{$result['organization']->name}] provisioned successfully.");
    }
}
