<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeofenceEvent extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'geofence_events';

    public const TYPE_ENTER = 'enter';

    public const TYPE_EXIT = 'exit';

    public const TYPE_DWELL = 'dwell';

    protected $fillable = [
        'organization_id',
        'geofence_id',
        'load_id',
        'stop_id',
        'driver_id',
        'truck_id',
        'event_type',
        'dwell_minutes',
        'recorded_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'dwell_minutes' => 'integer',
            'recorded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function geofence(): BelongsTo
    {
        return $this->belongsTo(Geofence::class);
    }

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(LoadStop::class);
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
