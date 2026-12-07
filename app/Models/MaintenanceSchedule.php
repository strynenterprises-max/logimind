<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceSchedule extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'truck_id',
        'trailer_id',
        'service_name',
        'interval_miles',
        'interval_days',
        'last_service_date',
        'last_service_odometer',
        'next_service_date',
        'next_service_odometer',
        'is_overdue',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'interval_miles' => 'integer',
            'interval_days' => 'integer',
            'last_service_odometer' => 'integer',
            'next_service_odometer' => 'integer',
            'last_service_date' => 'date',
            'next_service_date' => 'date',
            'is_overdue' => 'boolean',
        ];
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function trailer(): BelongsTo
    {
        return $this->belongsTo(Trailer::class);
    }

    /**
     * Check if this schedule is currently overdue based on target mileage or date.
     */
    public function checkOverdue(?int $currentOdometer = null): bool
    {
        $today = now()->startOfDay();

        if ($this->next_service_date && $this->next_service_date->lt($today)) {
            return true;
        }

        if ($this->next_service_odometer && $currentOdometer && $currentOdometer >= $this->next_service_odometer) {
            return true;
        }

        return false;
    }
}
