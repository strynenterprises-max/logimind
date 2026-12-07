<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrder extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_WAITING_FOR_PARTS = 'waiting_for_parts';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_CRITICAL = 'critical';

    protected $fillable = [
        'organization_id',
        'work_order_number',
        'truck_id',
        'trailer_id',
        'status',
        'priority',
        'maintenance_type',
        'description',
        'vendor_or_shop_name',
        'odometer_at_service',
        'total_labor_cost',
        'total_parts_cost',
        'total_cost',
        'scheduled_date',
        'started_at',
        'completed_at',
        'assigned_mechanic_id',
        'completed_by',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'odometer_at_service' => 'integer',
            'total_labor_cost' => 'decimal:2',
            'total_parts_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'scheduled_date' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_mechanic_id');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WorkOrderItem::class);
    }

    public function defects(): HasMany
    {
        return $this->hasMany(InspectionDefect::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function recalculateCosts(): void
    {
        $parts = (float) $this->items()->where('item_type', 'part')->sum('total_cost');
        $labor = (float) $this->items()->where('item_type', 'labor')->sum('total_cost');
        $misc = (float) $this->items()->where('item_type', 'misc')->sum('total_cost');
        $total = round($parts + $labor + $misc, 2);

        $this->update([
            'total_parts_cost' => $parts,
            'total_labor_cost' => $labor,
            'total_cost' => $total,
        ]);
    }
}
