<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

class PermissionService
{
    /**
     * Cache for resolved user permissions within the current request.
     *
     * @var array<string, array<string, bool>>
     */
    protected array $userPermissionCache = [];

    /**
     * Check if a user has a specific permission.
     * Deny wins; deny by default.
     */
    public function userHasPermission(User $user, string $permissionSlug): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        $userId = $user->id;

        if (! isset($this->userPermissionCache[$userId])) {
            $this->loadUserPermissions($user);
        }

        return $this->userPermissionCache[$userId][$permissionSlug] ?? false;
    }

    /**
     * Load and resolve all permissions for a user:
     * - Collect all permissions granted by assigned roles.
     * - Apply direct user grants.
     * - Apply direct user DENY overrides (which override any role grants).
     */
    public function loadUserPermissions(User $user): array
    {
        $permissions = [];

        // 1. Union of all roles' permissions
        $user->load('roles.permissions');
        foreach ($user->roles as $role) {
            foreach ($role->permissions as $permission) {
                $permissions[$permission->slug] = true;
            }
        }

        // 2. Direct user permissions with deny wins
        $user->load('directPermissions');
        foreach ($user->directPermissions as $direct) {
            $isGranted = (bool) $direct->pivot->is_granted;
            if (! $isGranted) {
                // Deny wins: explicit false overrules any role grant
                $permissions[$direct->slug] = false;
            } else {
                $permissions[$direct->slug] = true;
            }
        }

        // Filter out false values for active permission array
        $activePermissions = array_filter($permissions, fn (bool $granted) => $granted);

        $this->userPermissionCache[$user->id] = $activePermissions;

        return array_keys($activePermissions);
    }

    /**
     * Assign or update a direct permission override for a user.
     */
    public function setPermissionOverride(User $user, string|Permission $permission, bool $isGranted): void
    {
        $permissionModel = is_string($permission)
            ? Permission::where('slug', $permission)->firstOrFail()
            : $permission;

        $user->directPermissions()->syncWithPivotValues(
            [$permissionModel->id],
            [
                'is_granted' => $isGranted,
                'organization_id' => $user->organization_id,
            ],
            false
        );

        unset($this->userPermissionCache[$user->id]);
    }
}
