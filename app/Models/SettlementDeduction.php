<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettlementDeduction extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const TYPE_FUEL_CARD = 'fuel_card';

    public const TYPE_CASH_ADVANCE = 'cash_advance';

    public const TYPE_INSURANCE = 'insurance';

    public const TYPE_TRUCK_LEASE = 'truck_lease';

    public const TYPE_MAINTENANCE = 'maintenance';

    public const TYPE_ESCROW = 'escrow';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'organization_id',
        'settlement_id',
        'deduction_type',
        'description',
        'amount',
        'reference_number',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(DriverSettlement::class, 'settlement_id');
    }
}
