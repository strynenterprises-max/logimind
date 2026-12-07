<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialTransaction extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'financial_transactions';

    public const TYPE_INVOICE_CREATED = 'invoice_created';

    public const TYPE_INVOICE_APPROVED = 'invoice_approved';

    public const TYPE_INVOICE_VOIDED = 'invoice_voided';

    public const TYPE_PAYMENT_RECEIVED = 'payment_received';

    public const TYPE_PAYMENT_ALLOCATED = 'payment_allocated';

    public const TYPE_SETTLEMENT_GENERATED = 'settlement_generated';

    public const TYPE_SETTLEMENT_APPROVED = 'settlement_approved';

    public const TYPE_SETTLEMENT_PAID = 'settlement_paid';

    public const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'organization_id',
        'transaction_type',
        'reference_type',
        'reference_id',
        'amount',
        'debit_credit',
        'actor_id',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
