<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SafetyIncident extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const TYPE_COLLISION = 'collision';

    public const TYPE_CITATION = 'citation';

    public const TYPE_SPILL = 'spill';

    public const TYPE_INJURY = 'injury';

    public const TYPE_CARGO_THEFT = 'cargo_theft';

    public const TYPE_EQUIPMENT_DAMAGE = 'equipment_damage';

    public const TYPE_NEAR_MISS = 'near_miss';

    public const SEVERITY_LOW = 'low';

    public const SEVERITY_MEDIUM = 'medium';

    public const SEVERITY_HIGH = 'high';

    public const SEVERITY_CRITICAL_DOT = 'critical_dot_recordable';

    public const STATUS_OPEN = 'open';

    public const STATUS_UNDER_INVESTIGATION = 'under_investigation';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'organization_id',
        'incident_number',
        'driver_id',
        'truck_id',
        'trailer_id',
        'load_id',
        'incident_type',
        'severity',
        'status',
        'incident_date',
        'location',
        'city',
        'state',
        'police_report_number',
        'issuing_agency',
        'is_preventable',
        'is_dot_recordable',
        'description',
        'action_plan',
        'claim_cost_estimate',
        'reported_by',
        'investigated_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'datetime',
            'is_preventable' => 'boolean',
            'is_dot_recordable' => 'boolean',
            'claim_cost_estimate' => 'decimal:2',
            'closed_at' => 'datetime',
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

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function investigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'investigated_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_OPEN, self::STATUS_UNDER_INVESTIGATION], true);
    }
}
