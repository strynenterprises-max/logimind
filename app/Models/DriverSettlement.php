<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriverSettlement extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    protected $fillable = [
        'organization_id',
        'driver_id',
        'settlement_number',
        'pay_period_start',
        'pay_period_end',
        'total_miles',
        'gross_pay',
        'total_deductions',
        'total_reimbursements',
        'net_pay',
        'status',
        'payment_date',
        'payment_reference',
        'approved_at',
        'approved_by',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'pay_period_start' => 'date',
            'pay_period_end' => 'date',
            'total_miles' => 'decimal:2',
            'gross_pay' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'total_reimbursements' => 'decimal:2',
            'net_pay' => 'decimal:2',
            'payment_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class, 'settlement_id');
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(SettlementDeduction::class, 'settlement_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recalculateNetPay(): void
    {
        $gross = (float) $this->items()->sum('amount');
        $deductions = (float) $this->deductions()->sum('amount');
        $net = round($gross - $deductions, 2);

        $this->update([
            'gross_pay' => $gross,
            'total_deductions' => $deductions,
            'net_pay' => $net,
        ]);
    }
}
