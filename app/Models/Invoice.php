<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SENT = 'sent';

    public const STATUS_PARTIALLY_PAID = 'partially_paid';

    public const STATUS_PAID = 'paid';

    public const STATUS_DISPUTED = 'disputed';

    public const STATUS_VOID = 'void';

    protected $fillable = [
        'organization_id',
        'load_id',
        'customer_id',
        'invoice_number',
        'status',
        'subtotal',
        'tax_amount',
        'total_amount',
        'balance_due',
        'paid_amount',
        'payment_terms_days',
        'issue_date',
        'due_date',
        'approved_at',
        'approved_by',
        'sent_at',
        'voided_at',
        'voided_by',
        'void_reason',
        'factoring_company_id',
        'factoring_schedule_id',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'payment_terms_days' => 'integer',
            'issue_date' => 'date',
            'due_date' => 'date',
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
            'voided_at' => 'datetime',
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function factoringCompany(): BelongsTo
    {
        return $this->belongsTo(FactoringCompany::class);
    }

    public function factoringSchedule(): BelongsTo
    {
        return $this->belongsTo(FactoringSchedule::class);
    }

    public function isImmutable(): bool
    {
        return in_array($this->status, [
            self::STATUS_APPROVED,
            self::STATUS_SENT,
            self::STATUS_PARTIALLY_PAID,
            self::STATUS_PAID,
            self::STATUS_VOID,
        ], true);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isVoid(): bool
    {
        return $this->status === self::STATUS_VOID;
    }

    public function recalculateTotals(): void
    {
        $subtotal = (float) $this->items()->sum('amount');
        $tax = (float) $this->tax_amount;
        $total = round($subtotal + $tax, 2);
        $paid = (float) $this->paid_amount;
        $balance = max(0.00, round($total - $paid, 2));

        $this->update([
            'subtotal' => $subtotal,
            'total_amount' => $total,
            'balance_due' => $balance,
        ]);
    }
}
