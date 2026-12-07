<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        protected AuditService $auditService,
        protected PermissionService $permissionService
    ) {}

    /**
     * Resolve active tenant ID or null for platform-wide SuperAdmin access.
     */
    protected function resolveTenantId(?Request $request = null): ?string
    {
        $user = auth()->user();

        if ($user?->is_super_admin) {
            if ($request && $request->filled('organization_id')) {
                return $request->input('organization_id');
            }

            return app()->bound('current_tenant_id') ? app('current_tenant_id') : null;
        }

        $tenantId = app()->bound('current_tenant_id') ? app('current_tenant_id') : $user?->organization_id;

        if (! $tenantId) {
            abort(404, 'No active tenant context.');
        }

        return $tenantId;
    }

    /**
     * USR-01: List users within tenant or platform-wide for SuperAdmin.
     */
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $authUser = auth()->user();
        $isSuperAdmin = (bool) ($authUser?->is_super_admin ?? false);
        $selectedOrgId = $request->input('organization_id');
        $tenantId = $this->resolveTenantId($request);

        $query = User::with(['roles', 'organization', 'directPermissions'])
            ->when($tenantId, fn ($q) => $q->where('organization_id', $tenantId))
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('role_id')) {
            $roleId = $request->role_id;
            $query->whereHas('roles', fn ($rq) => $rq->where('roles.id', $roleId));
        }

        if ($request->filled('mfa')) {
            if ($request->mfa === 'enabled') {
                $query->where('mfa_enabled', true);
            } elseif ($request->mfa === 'disabled') {
                $query->where('mfa_enabled', false);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->input('export') === 'csv') {
            $exportUsers = (clone $query)->get();
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="users_directory_'.now()->format('Y-m-d_His').'.csv"',
            ];

            return response()->stream(function () use ($exportUsers) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Name', 'Email', 'Phone', 'Organization', 'Roles', 'MFA Enabled', 'Status', 'Created At']);
                foreach ($exportUsers as $u) {
                    fputcsv($file, [
                        $u->name,
                        $u->email,
                        $u->phone ?? '',
                        $u->organization?->name ?? ($u->is_super_admin ? 'Platform Host' : 'Unassigned'),
                        $u->roles->pluck('name')->implode(', '),
                        $u->mfa_enabled ? 'Yes' : 'No',
                        $u->status,
                        $u->created_at?->format('Y-m-d H:i'),
                    ]);
                }
                fclose($file);
            }, 200, $headers);
        }

        $baseQuery = User::query()->when($tenantId, fn ($q) => $q->where('organization_id', $tenantId));
        $totalUsers = (clone $baseQuery)->count();
        $activeUsers = (clone $baseQuery)->where('status', 'active')->count();
        $suspendedUsers = (clone $baseQuery)->where('status', 'suspended')->count();
        $mfaEnrolled = (clone $baseQuery)->where('mfa_enabled', true)->count();
        $mfaPendingSensitive = (clone $baseQuery)
            ->where('mfa_enabled', false)
            ->where(function ($q) {
                $q->where('is_super_admin', true)
                    ->orWhereHas('roles', fn ($rq) => $rq->where('is_sensitive', true));
            })
            ->count();

        $metrics = [
            'total_users' => $totalUsers,
            'active_users' => $activeUsers,
            'suspended_users' => $suspendedUsers,
            'mfa_enrolled' => $mfaEnrolled,
            'mfa_rate' => $totalUsers > 0 ? round(($mfaEnrolled / $totalUsers) * 100, 1) : 0.0,
            'mfa_pending_sensitive' => $mfaPendingSensitive,
        ];

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::when($tenantId, fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $tenantId))
            ->orderBy('name')
            ->get();
        $permissions = Permission::orderBy('module')->orderBy('resource')->get();
        $organizations = $isSuperAdmin ? Organization::orderBy('name')->get() : collect();
        $routePrefix = $request->routeIs('superadmin.*') ? 'superadmin' : 'admin';

        if ($request->expectsJson()) {
            return response()->json($users);
        }

        return view('admin.users.index', compact(
            'users',
            'roles',
            'permissions',
            'organizations',
            'selectedOrgId',
            'isSuperAdmin',
            'metrics',
            'routePrefix'
        ));
    }

    /**
     * USR-01: Create a new user within tenant or platform.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $authUser = auth()->user();
        $tenantId = $this->resolveTenantId($request);

        $validated = $request->validate([
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:8'],
            'role_ids' => ['required', 'array'],
            'role_ids.*' => ['exists:roles,id'],
        ]);

        $targetOrgId = $authUser?->is_super_admin
            ? ($validated['organization_id'] ?? $tenantId)
            : $tenantId;

        $password = $validated['password'] ?? Str::random(12);

        $user = User::create([
            'organization_id' => $targetOrgId,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'name' => "{$validated['first_name']} {$validated['last_name']}",
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($password),
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);

        $user->roles()->sync($validated['role_ids']);

        $this->auditService->log(
            action: 'user.created',
            entity: $user,
            oldValues: null,
            newValues: [
                'user_id' => $user->id,
                'email' => $user->email,
                'roles' => $validated['role_ids'],
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'User created successfully.',
                'user' => $user->load('roles'),
            ], 201);
        }

        $routePrefix = $request->routeIs('superadmin.*') ? 'superadmin' : 'admin';

        return redirect()->route("{$routePrefix}.users.index")
            ->with('success', "User [{$user->name}] created successfully.");
    }

    /**
     * USR-01: Update user roles, status, and direct permission overrides.
     */
    public function update(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $tenantId = $this->resolveTenantId($request);

        // Prevent cross-tenant modification
        if (! auth()->user()->is_super_admin && $user->organization_id !== $tenantId) {
            abort(404);
        }

        $validated = $request->validate([
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'in:active,suspended,pending'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['exists:roles,id'],
            'permission_overrides' => ['nullable', 'array'], // [permission_id => bool]
        ]);

        $oldRoles = $user->roles()->pluck('slug')->toArray();

        $firstName = $validated['first_name'] ?? $user->first_name;
        $lastName = $validated['last_name'] ?? $user->last_name;

        $updateData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => trim("{$firstName} {$lastName}"),
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $user->phone,
            'status' => $validated['status'] ?? $user->status,
        ];

        if (auth()->user()->is_super_admin && array_key_exists('organization_id', $validated)) {
            $updateData['organization_id'] = $validated['organization_id'] ?: null;
        }

        $user->update($updateData);

        if (isset($validated['role_ids'])) {
            $user->roles()->sync($validated['role_ids']);
        }

        // Direct permission overrides (Deny Wins)
        if (isset($validated['permission_overrides'])) {
            foreach ($validated['permission_overrides'] as $permissionId => $isGranted) {
                $permission = Permission::findOrFail($permissionId);
                $this->permissionService->setPermissionOverride($user, $permission, (bool) $isGranted);
            }
        }

        $newRoles = $user->fresh()->roles()->pluck('slug')->toArray();

        $this->auditService->logPermissionChange(
            target: $user,
            oldRolesOrPerms: ['roles' => $oldRoles],
            newRolesOrPerms: ['roles' => $newRoles]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'User updated successfully.',
                'user' => $user->fresh(['roles', 'directPermissions']),
            ]);
        }

        $routePrefix = $request->routeIs('superadmin.*') ? 'superadmin' : 'admin';

        return redirect()->route("{$routePrefix}.users.index")
            ->with('success', "User [{$user->name}] updated successfully.");
    }
}
