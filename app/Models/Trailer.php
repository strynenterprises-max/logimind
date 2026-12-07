<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trailer extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'unit_number',
        'vin',
        'make',
        'model',
        'year',
        'trailer_type',
        'length_feet',
        'has_liftgate',
        'license_plate',
        'license_plate_state',
        'registration_expiration_date',
        'annual_inspection_expiration_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'length_feet' => 'integer',
            'has_liftgate' => 'boolean',
            'registration_expiration_date' => 'date',
            'annual_inspection_expiration_date' => 'date',
        ];
    }

    public function loads(): HasMany
    {
        return $this->hasMany(Load::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function vehicleInspections(): HasMany
    {
        return $this->hasMany(VehicleInspection::class);
    }

    public function safetyIncidents(): HasMany
    {
        return $this->hasMany(SafetyIncident::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }
}
