<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionDefect extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const SEVERITY_MINOR = 'minor';

    public const SEVERITY_MAJOR = 'major';

    public const SEVERITY_CRITICAL = 'critical_out_of_service';

    protected $fillable = [
        'organization_id',
        'inspection_id',
        'component',
        'severity',
        'description',
        'is_corrected',
        'corrected_at',
        'corrected_by',
        'work_order_id',
    ];

    protected function casts(): array
    {
        return [
            'is_corrected' => 'boolean',
            'corrected_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(VehicleInspection::class, 'inspection_id');
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function isCritical(): bool
    {
        return $this->severity === self::SEVERITY_CRITICAL;
    }
}
