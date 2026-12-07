<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * ROL-01: List roles and permissions.
     */
    public function index(Request $request): View|JsonResponse
    {
        $tenantId = app()->bound('current_tenant_id') ? app('current_tenant_id') : auth()->user()?->organization_id;

        $roles = Role::with('permissions')
            ->whereNull('organization_id')
            ->orWhere('organization_id', $tenantId)
            ->get();

        $permissions = Permission::orderBy('module')->orderBy('resource')->get()->groupBy('module');

        if ($request->expectsJson()) {
            return response()->json([
                'roles' => $roles,
                'permissions' => $permissions,
            ]);
        }

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    /**
     * ROL-01: Create a custom role for the tenant.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $tenantId = app()->bound('current_tenant_id') ? app('current_tenant_id') : auth()->user()?->organization_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['exists:permissions,id'],
        ]);

        $slug = Str::slug($validated['name']);

        $role = Role::create([
            'organization_id' => $tenantId,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'is_sensitive' => false,
        ]);

        $role->permissions()->sync($validated['permission_ids']);

        $this->auditService->log('role.created', $role, null, [
            'name' => $role->name,
            'permissions_count' => count($validated['permission_ids']),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Custom role created successfully.',
                'role' => $role->load('permissions'),
            ], 201);
        }

        return redirect()->route('admin.roles.index')
            ->with('success', "Role [{$role->name}] created successfully.");
    }
}
