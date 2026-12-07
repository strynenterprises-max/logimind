<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'dot_number',
        'mc_number',
        'email',
        'phone',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'country',
        'status',
        'created_by',
        'updated_by',
    ];

    /**
     * Settings for this organization.
     */
    public function settings(): HasOne
    {
        return $this->hasOne(OrganizationSetting::class, 'organization_id');
    }

    /**
     * Users belonging to this organization.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'organization_id');
    }

    /**
     * Custom roles for this organization.
     */
    public function roles(): HasMany
    {
        return $this->hasMany(Role::class, 'organization_id');
    }

    /**
     * Audit logs for this organization.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'organization_id');
    }

    /**
     * Break glass sessions targeting this organization.
     */
    public function breakGlassSessions(): HasMany
    {
        return $this->hasMany(BreakGlassSession::class, 'organization_id');
    }

    public function ssoProviders(): HasMany
    {
        return $this->hasMany(SsoProvider::class, 'organization_id');
    }

    public function automationRules(): HasMany
    {
        return $this->hasMany(AutomationRule::class, 'organization_id');
    }

    public function automationLogs(): HasMany
    {
        return $this->hasMany(AutomationLog::class, 'organization_id');
    }

    public function trucks(): HasMany
    {
        return $this->hasMany(Truck::class, 'organization_id');
    }

    public function trailers(): HasMany
    {
        return $this->hasMany(Trailer::class, 'organization_id');
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class, 'organization_id');
    }

    public function loads(): HasMany
    {
        return $this->hasMany(Load::class, 'organization_id');
    }
}
