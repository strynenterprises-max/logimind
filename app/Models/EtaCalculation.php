<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtaCalculation extends Model
{
    use BelongsToTenant, HasUuids;

    protected $fillable = [
        'organization_id',
        'load_id',
        'stop_id',
        'current_latitude',
        'current_longitude',
        'destination_latitude',
        'destination_longitude',
        'remaining_distance_miles',
        'remaining_duration_minutes',
        'estimated_arrival_at',
        'appointment_window_end',
        'delay_minutes',
        'is_delayed',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'current_latitude' => 'decimal:7',
            'current_longitude' => 'decimal:7',
            'destination_latitude' => 'decimal:7',
            'destination_longitude' => 'decimal:7',
            'remaining_distance_miles' => 'decimal:2',
            'remaining_duration_minutes' => 'integer',
            'estimated_arrival_at' => 'datetime',
            'appointment_window_end' => 'datetime',
            'delay_minutes' => 'integer',
            'is_delayed' => 'boolean',
            'calculated_at' => 'datetime',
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

    public function stop(): BelongsTo
    {
        return $this->belongsTo(LoadStop::class);
    }
}
