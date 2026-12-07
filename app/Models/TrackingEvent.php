<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'tracking_events';

    protected $fillable = [
        'organization_id',
        'load_id',
        'driver_id',
        'truck_id',
        'latitude',
        'longitude',
        'speed_mph',
        'heading_degrees',
        'altitude_feet',
        'odometer_miles',
        'battery_level_percent',
        'source',
        'address_reverse_geo',
        'recorded_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'speed_mph' => 'decimal:2',
            'heading_degrees' => 'decimal:2',
            'altitude_feet' => 'decimal:2',
            'odometer_miles' => 'integer',
            'battery_level_percent' => 'integer',
            'recorded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }
}
