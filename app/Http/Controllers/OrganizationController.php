<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\TenantProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function __construct(
        protected TenantProvisioningService $provisioningService
    ) {}

    /**
     * ORG-01: List organizations (Super Admin only).
     */
    public function index(Request $request): View|JsonResponse
    {
        if (! auth()->user()?->is_super_admin) {
            abort(403, 'Only Platform Super Administrators can access organization management.');
        }

        $organizations = Organization::withCount('users')
            ->latest()
            ->paginate(15);

        if ($request->expectsJson()) {
            return response()->json($organizations);
        }

        return view('admin.organizations.index', compact('organizations'));
    }

    /**
     * ORG-01: Provision a new organization.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if (! auth()->user()?->is_super_admin) {
            abort(403, 'Only Platform Super Administrators can provision organizations.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'dot_number' => ['nullable', 'string', 'max:50'],
            'mc_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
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

        return redirect()->route('admin.organizations.index')
            ->with('success', "Organization [{$result['organization']->name}] provisioned successfully.");
    }
}
