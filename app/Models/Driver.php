<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'driver_type',
        'pay_type',
        'pay_rate',
        'status',
        'cdl_number',
        'cdl_state',
        'cdl_expiration_date',
        'medical_card_expiration_date',
        'hire_date',
        'termination_date',
        'emergency_contact_name',
        'emergency_contact_phone',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'pay_rate' => 'decimal:2',
            'cdl_expiration_date' => 'date',
            'medical_card_expiration_date' => 'date',
            'hire_date' => 'date',
            'termination_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(DriverQualification::class);
    }

    public function assignedTruck(): HasOne
    {
        return $this->hasOne(Truck::class, 'assigned_driver_id');
    }

    public function loads(): HasMany
    {
        return $this->hasMany(Load::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class);
    }

    public function activeDispatch(): HasOne
    {
        return $this->hasOne(Dispatch::class)->where('status', Dispatch::STATUS_ACTIVE)->latestOfMany();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DriverAssignment::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderByDesc('recorded_at');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(DriverSettlement::class);
    }

    public function vehicleInspections(): HasMany
    {
        return $this->hasMany(VehicleInspection::class);
    }

    public function safetyIncidents(): HasMany
    {
        return $this->hasMany(SafetyIncident::class);
    }

    public function drugTests(): HasMany
    {
        return $this->hasMany(DriverDrugTest::class);
    }

    public function mobileSessions(): HasMany
    {
        return $this->hasMany(DriverMobileSession::class);
    }

    public function offlineEvents(): HasMany
    {
        return $this->hasMany(DriverOfflineEvent::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function isComplianceValid(): bool
    {
        $today = now()->startOfDay();

        if ($this->cdl_expiration_date && $this->cdl_expiration_date->lt($today)) {
            return false;
        }

        if ($this->medical_card_expiration_date && $this->medical_card_expiration_date->lt($today)) {
            return false;
        }

        return true;
    }
}
