<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverOfflineEvent extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const TYPE_STOP_ARRIVAL = 'stop_arrival';

    public const TYPE_STOP_DEPARTURE = 'stop_departure';

    public const TYPE_POD_UPLOADED = 'pod_uploaded';

    public const TYPE_GPS_PING = 'gps_ping';

    protected $fillable = [
        'organization_id',
        'driver_id',
        'load_id',
        'stop_id',
        'event_type',
        'payload',
        'idempotency_key',
        'client_timestamp',
        'synced_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'client_timestamp' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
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
}
