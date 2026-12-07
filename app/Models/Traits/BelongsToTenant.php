<?php

namespace App\Models\Traits;

use App\Models\Organization;
use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    /**
     * Boot the BelongsToTenant trait.
     */
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model): void {
            if (empty($model->organization_id)) {
                $tenantId = TenantScope::resolveCurrentTenantId();
                if ($tenantId) {
                    $model->organization_id = $tenantId;
                }
            }
        });
    }

    /**
     * Get the organization that owns this record.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * Scope query to bypass tenant isolation.
     */
    public function scopeWithoutTenancy(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    /**
     * Scope query to a specific tenant explicitly.
     */
    public function scopeForTenant(Builder $query, string $organizationId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)->where($this->getTable().'.organization_id', $organizationId);
    }
}
