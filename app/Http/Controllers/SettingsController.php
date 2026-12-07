<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Resolve the active tenant ID, allowing SuperAdmin selection or fallback to first carrier.
     */
    protected function resolveTenantId(?Request $request = null): string
    {
        $user = auth()->user();

        if ($user?->is_super_admin) {
            $requestedOrgId = $request?->input('organization_id');
            if ($requestedOrgId) {
                return $requestedOrgId;
            }

            if (app()->bound('current_tenant_id')) {
                return app('current_tenant_id');
            }

            $firstOrgId = Organization::orderBy('name')->value('id');
            if ($firstOrgId) {
                return $firstOrgId;
            }

            abort(404, 'No carrier organizations exist yet.');
        }

        $tenantId = app()->bound('current_tenant_id') ? app('current_tenant_id') : $user?->organization_id;

        if (! $tenantId) {
            abort(404, 'No active tenant context.');
        }

        return $tenantId;
    }

    /**
     * System Settings & Organization Profile.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);
        $tenantId = $this->resolveTenantId($request);
        $organization = Organization::with('settings')->findOrFail($tenantId);
        $organizations = $isSuperAdmin ? Organization::orderBy('name')->get() : collect();
        $canEdit = (bool) $user?->hasPermission('settings.organization.edit');

        $settingsRoles = Role::whereHas('permissions', function ($q) {
            $q->whereIn('slug', ['settings.organization.view', 'settings.organization.edit']);
        })
            ->with(['permissions' => fn ($q) => $q->whereIn('slug', ['settings.organization.view', 'settings.organization.edit'])])
            ->orderBy('name')
            ->get();

        return view('settings.index', compact(
            'organization',
            'organizations',
            'isSuperAdmin',
            'canEdit',
            'settingsRoles'
        ));
    }

    /**
     * Update Organization & Operational Settings.
     */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $tenantId = $this->resolveTenantId($request);
        $organization = Organization::with('settings')->findOrFail($tenantId);

        $validated = $request->validate([
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'name' => ['required', 'string', 'max:255'],
            'dot_number' => ['nullable', 'string', 'max:50'],
            'mc_number' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'cost_per_mile' => ['required', 'numeric', 'min:0.50', 'max:10.00'],
            'min_margin_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'require_pod_for_invoice' => ['boolean'],
            'auto_invoice_on_pod' => ['boolean'],
            'default_payment_terms_days' => ['required', 'integer', 'min:0', 'max:120'],
            'invoice_approval_threshold' => ['required', 'numeric', 'min:0'],
            'timezone' => ['required', 'string'],
            'currency' => ['nullable', 'string', 'in:USD,CAD,MXN'],
        ]);

        $oldOrg = $organization->toArray();
        $oldSettings = $organization->settings?->toArray();

        $organization->update([
            'name' => $validated['name'],
            'dot_number' => $validated['dot_number'] ?? null,
            'mc_number' => $validated['mc_number'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
        ]);

        $organization->settings()->updateOrCreate(
            ['organization_id' => $organization->id],
            [
                'cost_per_mile' => $validated['cost_per_mile'],
                'min_margin_percentage' => $validated['min_margin_percentage'],
                'require_pod_for_invoice' => $request->boolean('require_pod_for_invoice'),
                'auto_invoice_on_pod' => $request->boolean('auto_invoice_on_pod'),
                'default_payment_terms_days' => $validated['default_payment_terms_days'],
                'invoice_approval_threshold' => $validated['invoice_approval_threshold'],
                'timezone' => $validated['timezone'],
                'currency' => $validated['currency'] ?? ($organization->settings?->currency ?? 'USD'),
            ]
        );

        $this->auditService->log(
            action: 'settings.updated',
            entity: $organization,
            oldValues: array_merge($oldOrg, $oldSettings ?? []),
            newValues: $validated
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Settings updated successfully.']);
        }

        $redirectParams = auth()->user()?->is_super_admin ? ['organization_id' => $organization->id] : [];

        return redirect()->route('settings.index', $redirectParams)
            ->with('success', "Settings for [{$organization->name}] updated successfully.");
    }

    /**
     * SCR-152: Audit Log Inspector Screen.
     */
    public function auditLogs(Request $request): View|JsonResponse
    {
        $tenantId = app()->bound('current_tenant_id') ? app('current_tenant_id') : auth()->user()?->organization_id;

        $query = AuditLog::with('actor')->latest('created_at');

        if (! auth()->user()->is_super_admin) {
            $query->where('organization_id', $tenantId);
        } elseif ($tenantId) {
            $query->where('organization_id', $tenantId);
        }

        if ($request->filled('action')) {
            $query->where('action', 'like', "%{$request->action}%");
        }

        if ($request->filled('flag')) {
            $query->whereJsonContains("flags->{$request->flag}", true);
        }

        $logs = $query->paginate(25);

        if ($request->expectsJson()) {
            return response()->json($logs);
        }

        return view('settings.audit-logs', compact('logs'));
    }
}
