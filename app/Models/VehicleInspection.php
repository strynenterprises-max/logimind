<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleInspection extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const TYPE_PRE_TRIP = 'pre_trip';

    public const TYPE_POST_TRIP = 'post_trip';

    public const TYPE_DOT_ROADSIDE = 'dot_roadside';

    public const CONDITION_SATISFACTORY = 'satisfactory';

    public const CONDITION_DEFECTS_CORRECTED = 'defects_corrected';

    public const CONDITION_DEFECTS_UNCORRECTED = 'defects_uncorrected';

    protected $fillable = [
        'organization_id',
        'inspection_number',
        'driver_id',
        'truck_id',
        'trailer_id',
        'inspection_type',
        'odometer_reading',
        'condition_status',
        'has_critical_defects',
        'certified_by_driver',
        'mechanic_signature_name',
        'mechanic_signed_at',
        'remarks',
        'location',
        'inspected_at',
    ];

    protected function casts(): array
    {
        return [
            'odometer_reading' => 'integer',
            'has_critical_defects' => 'boolean',
            'certified_by_driver' => 'boolean',
            'mechanic_signed_at' => 'datetime',
            'inspected_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function trailer(): BelongsTo
    {
        return $this->belongsTo(Trailer::class);
    }

    public function defects(): HasMany
    {
        return $this->hasMany(InspectionDefect::class, 'inspection_id');
    }

    public function hasUncorrectedDefects(): bool
    {
        return $this->condition_status === self::CONDITION_DEFECTS_UNCORRECTED
            || $this->defects()->where('is_corrected', false)->exists();
    }
}
