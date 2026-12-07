<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Load extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    // 20-State Machine Statuses
    public const STATUS_DRAFT = 'draft';

    public const STATUS_QUOTED = 'quoted';

    public const STATUS_BOOKED = 'booked';

    public const STATUS_PLANNED = 'planned';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_DISPATCHED = 'dispatched';

    public const STATUS_EN_ROUTE_TO_PICKUP = 'en_route_to_pickup';

    public const STATUS_AT_PICKUP = 'at_pickup';

    public const STATUS_LOADED = 'loaded';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_AT_DELIVERY = 'at_delivery';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_POD_PENDING = 'pod_pending';

    public const STATUS_POD_RECEIVED = 'pod_received';

    public const STATUS_POD_VERIFIED = 'pod_verified';

    public const STATUS_READY_TO_INVOICE = 'ready_to_invoice';

    public const STATUS_INVOICED = 'invoiced';

    public const STATUS_PAID = 'paid';

    public const STATUS_EXCEPTION = 'exception';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'organization_id',
        'load_number',
        'customer_id',
        'reference_number',
        'status',
        'previous_status',
        'equipment_type',
        'total_miles',
        'empty_miles',
        'base_rate',
        'fuel_surcharge',
        'accessorial_rate',
        'total_rate',
        'currency',
        'driver_id',
        'truck_id',
        'trailer_id',
        'dispatcher_id',
        'is_pod_verified',
        'special_instructions',
        'internal_notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'total_miles' => 'decimal:2',
            'empty_miles' => 'decimal:2',
            'base_rate' => 'decimal:2',
            'fuel_surcharge' => 'decimal:2',
            'accessorial_rate' => 'decimal:2',
            'total_rate' => 'decimal:2',
            'is_pod_verified' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatcher_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(LoadStop::class)->orderBy('stop_sequence');
    }

    public function commodities(): HasMany
    {
        return $this->hasMany(LoadCommodity::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(LoadStatusHistory::class)->orderByDesc('created_at');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class);
    }

    public function activeDispatch(): HasOne
    {
        return $this->hasOne(Dispatch::class)->where('status', Dispatch::STATUS_ACTIVE)->latestOfMany();
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderByDesc('recorded_at');
    }

    public function transitExceptions(): HasMany
    {
        return $this->hasMany(TransitException::class)->latest();
    }

    public function etaCalculations(): HasMany
    {
        return $this->hasMany(EtaCalculation::class)->latest();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function activeInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->where('status', '!=', Invoice::STATUS_VOID)->latestOfMany();
    }

    public function pickupStop(): ?LoadStop
    {
        if ($this->relationLoaded('stops')) {
            return $this->stops->firstWhere('stop_type', 'pickup');
        }

        return $this->stops()->where('stop_type', 'pickup')->first();
    }

    public function deliveryStop(): ?LoadStop
    {
        if ($this->relationLoaded('stops')) {
            return $this->stops->where('stop_type', 'delivery')->sortByDesc('stop_sequence')->first();
        }

        return $this->stops()->where('stop_type', 'delivery')->orderByDesc('stop_sequence')->first();
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED], true);
    }

    public function calculateTotalRate(): float
    {
        return round((float) $this->base_rate + (float) $this->fuel_surcharge + (float) $this->accessorial_rate, 2);
    }
}
