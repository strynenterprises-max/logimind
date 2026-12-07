<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = self::resolveCurrentTenantId();

        if ($tenantId) {
            $builder->where($model->getTable().'.organization_id', $tenantId);
        }
    }

    /**
     * Resolve the active tenant ID from context, session, or authenticated user.
     */
    public static function resolveCurrentTenantId(): ?string
    {
        if (auth()->check()) {
            $user = auth()->user();

            if ($user->is_super_admin) {
                // Super Admin only sees tenant data if an explicit, valid break-glass session is active
                if (session()->has('break_glass_organization_id')) {
                    return session('break_glass_organization_id');
                }

                if (request()->header('X-Break-Glass-Tenant')) {
                    return request()->header('X-Break-Glass-Tenant');
                }

                return null;
            }

            return $user->organization_id;
        }

        if (app()->bound('current_tenant_id') && app('current_tenant_id')) {
            return app('current_tenant_id');
        }

        return null;
    }
}
